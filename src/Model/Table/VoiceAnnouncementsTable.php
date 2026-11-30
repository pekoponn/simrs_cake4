<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Locator\LocatorAwareTrait;
use Cake\ORM\Table;

/**
 * Antrean pusat panggilan suara (admisi + semua poli) untuk satu speaker.
 *
 * Siklus satu pengumuman:
 *  enqueue() -> claimNext() oleh halaman speaker -> complete() setelah suara selesai
 *  -> dijadwalkan ulang (next_play_at) selama jumlah ulangan belum habis,
 *     atau dimatikan (is_active = 0).
 */
class VoiceAnnouncementsTable extends Table
{
    use LocatorAwareTrait;

    private const STALE_CLAIM_SECONDS = 30;        // klaim yang tak diselesaikan dianggap gagal
    private const FIRST_PLAY_EXPIRE_SECONDS = 600; // panggilan yang belum pernah bunyi & terlalu lama -> dibuang

    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('voice_announcements');
        $this->setPrimaryKey('id');
    }

    /** "A-003" -> "A 3" supaya dibaca "a tiga", bukan "a strip nol nol tiga". */
    public static function speakableCode(string $code): string
    {
        $code = trim($code);
        if (preg_match('/^([A-Za-z]+)[\s-]*(\d+)$/', $code, $m)) {
            return strtoupper($m[1]) . ' ' . (int)$m[2];
        }
        if (ctype_digit($code)) {
            return (string)(int)$code;
        }

        return str_replace('-', ' ', $code);
    }

    private function ts($value): int
    {
        if ($value instanceof \DateTimeInterface) {
            return (int)strtotime($value->format('Y-m-d H:i:s'));
        }

        return (int)strtotime((string)$value);
    }

    /** Masukkan panggilan baru. Panggilan lama dengan sumber+ref yang sama otomatis diganti. */
    public function enqueue(
        string $source,
        ?int $refId,
        string $queueCode,
        string $message,
        ?string $polyclinic = null,
        ?string $destination = null,
        bool $repeatable = false
    ): int {
        $nowStr = date('Y-m-d H:i:s');

        if ($refId !== null) {
            $this->updateAll(
                ['is_active' => 0, 'stop_reason' => 'replaced', 'modified' => $nowStr],
                ['source' => $source, 'source_ref_id' => $refId, 'is_active' => 1]
            );
        }

        $row = $this->newEmptyEntity();
        $row->set([
            'source' => $source,
            'source_ref_id' => $refId,
            'queue_code' => $queueCode,
            'polyclinic_name' => $polyclinic,
            'destination' => $destination,
            'message' => $message,
            'is_active' => 1,
            'repeatable' => $repeatable ? 1 : 0,
            'repeat_until' => null,
            'next_play_at' => $nowStr,
            'play_count' => 0,
            'created' => $nowStr,
            'modified' => $nowStr,
        ]);
        $this->saveOrFail($row);

        return (int)$row->id;
    }

    /** Pengumuman berikutnya yang sudah waktunya diputar (urut: yang paling dulu ditekan). */
    public function claimNext(string $token)
    {
        $this->expireOldDays();
        $this->reconcileAdmisi();
        $now = date('Y-m-d H:i:s');
        $stale = date('Y-m-d H:i:s', time() - self::STALE_CLAIM_SECONDS);
        $free = function ($exp) use ($stale) {
            return $exp->or_(['claimed_at IS' => null, 'claimed_at <' => $stale]);
        };

        for ($i = 0; $i < 10; $i++) {
            $row = $this->find()
                ->where(['is_active' => 1, 'next_play_at <=' => $now])
                ->where($free)
                ->order(['next_play_at' => 'ASC', 'id' => 'ASC'])
                ->first();
            if (!$row) {
                return null;
            }

            $problem = $this->validityProblem($row);
            if ($problem !== null) {
                $this->updateAll(
                    ['is_active' => 0, 'stop_reason' => $problem, 'modified' => $now],
                    ['id' => $row->id]
                );
                continue;
            }

            // Klaim atomik: kalau ada 2 tab speaker, hanya satu yang berhasil.
            $stmt = $this->query()->update()
                ->set(['claimed_at' => $now, 'claimed_by' => $token])
                ->where(['id' => $row->id, 'is_active' => 1])
                ->where($free)
                ->execute();
            if ($stmt->rowCount() > 0) {
                return $row;
            }
        }

        return null;
    }

    private function validityProblem($row): ?string
    {
        // Poli: ulang hanya selama pasien masih berstatus "called" (belum ditekan Sudah Datang).
        if ($row->source === 'poli' && !empty($row->source_ref_id)) {
            $visit = $this->getTableLocator()->get('OutpatientVisits')->find()
                ->select(['id', 'status'])
                ->where(['id' => $row->source_ref_id])
                ->first();
            if (!$visit || (string)$visit->status !== 'called') {
                return $this->stopReasonForStatus($visit ? (string)$visit->status : null);
            }
        }

        $now = time();
        if ((int)$row->play_count === 0 && $this->ts($row->created) < $now - self::FIRST_PLAY_EXPIRE_SECONDS) {
            return 'expired';
        }

        return null;
    }

    /** Dipanggil setelah suara selesai diputar: jadwalkan ulang atau selesai. */
    public function complete(int $id, string $token): bool
    {
        $row = $this->find()->where(['id' => $id])->first();
        if (!$row || (string)$row->claimed_by !== $token) {
            return false;
        }

        $settings = $this->getTableLocator()->get('VoiceCallSettings')->current();
        $interval = max(10, (int)$settings->repeat_interval_seconds);
        $now = time();
        $nowStr = date('Y-m-d H:i:s', $now);

        $fields = [
            'play_count' => (int)$row->play_count + 1,
            'last_played_at' => $nowStr,
            'claimed_at' => null,
            'claimed_by' => null,
            'modified' => $nowStr,
        ];

        if ((int)$row->is_active === 1) {
            // total bunyi = 1 (pertama) + jumlah pengulangan
            $maxPlays = 1 + max(0, (int)$settings->repeat_count);
            if ((int)$row->repeatable === 1 && (int)$row->play_count + 1 < $maxPlays) {
                $fields['next_play_at'] = date('Y-m-d H:i:s', $now + $interval);
            } else {
                $fields['is_active'] = 0;
                $fields['stop_reason'] = 'finished';
            }
        }

        $this->updateAll($fields, ['id' => $id]);

        return true;
    }

    public function stop(int $id): void
    {
        $this->updateAll(
            ['is_active' => 0, 'stop_reason' => 'manual', 'claimed_at' => null, 'claimed_by' => null, 'modified' => date('Y-m-d H:i:s')],
            ['id' => $id]
        );
    }

    public function expireOldDays(): void
    {
        $todayStart = date('Y-m-d') . ' 00:00:00';
        $this->updateAll(
            ['is_active' => 0, 'stop_reason' => 'day_reset', 'claimed_at' => null, 'claimed_by' => null, 'modified' => date('Y-m-d H:i:s')],
            ['is_active' => 1, 'created <' => $todayStart]
        );
    }

    public function stopByRef(string $source, int $refId, string $reason): int
    {
        return $this->updateAll(
            ['is_active' => 0, 'stop_reason' => $reason, 'claimed_at' => null, 'claimed_by' => null, 'modified' => date('Y-m-d H:i:s')],
            ['source' => $source, 'source_ref_id' => $refId, 'is_active' => 1]
        );
    }

    public function stopByCode(string $source, string $queueCode, string $reason): int
    {
        return $this->updateAll(
            ['is_active' => 0, 'stop_reason' => $reason, 'claimed_at' => null, 'claimed_by' => null, 'modified' => date('Y-m-d H:i:s')],
            ['source' => $source, 'queue_code' => $queueCode, 'is_active' => 1, 'created >=' => date('Y-m-d') . ' 00:00:00']
        );
    }

    private function stopReasonForStatus(?string $status): string
    {
        switch ($status) {
            case 'in_progress':
                return 'patient_arrived';   // dokter menekan "Sudah Datang"
            case 'done':
                return 'visit_done';
            case 'cancelled':
                return 'visit_cancelled';
            default:
                return 'visit_changed';
        }
    }

    /**
     * Panggilan poli yang pasiennya sudah tidak berstatus "called"
     * (Sudah Datang / Selesai / Batal) langsung dimatikan, tidak menunggu giliran ulang berikutnya.
     */
    private function reconcilePoli(): void
    {
        $rows = $this->find()
            ->select(['id', 'source_ref_id'])
            ->where(['is_active' => 1, 'source' => 'poli', 'source_ref_id IS NOT' => null])
            ->all()->toList();
        if (!$rows) {
            return;
        }

        $ids = [];
        foreach ($rows as $r) {
            $ids[(int)$r->source_ref_id] = true;
        }
        $status = [];
        $visits = $this->getTableLocator()->get('OutpatientVisits')->find()
            ->select(['id', 'status'])
            ->where(['id IN' => array_keys($ids)])
            ->all();
        foreach ($visits as $v) {
            $status[(int)$v->id] = (string)$v->status;
        }

        $nowStr = date('Y-m-d H:i:s');
        foreach ($rows as $r) {
            $st = $status[(int)$r->source_ref_id] ?? null;
            if ($st === 'called') {
                continue;
            }
            $this->updateAll(
                ['is_active' => 0, 'stop_reason' => $this->stopReasonForStatus($st), 'modified' => $nowStr],
                ['id' => $r->id, 'is_active' => 1]
            );
        }
    }

        /** Panggilan admisi yang antreannya sudah punya registrasi langsung dimatikan. */
    private function reconcileAdmisi(): void
    {
        $rows = $this->find()
            ->select(['id', 'source_ref_id'])
            ->where(['is_active' => 1, 'source' => 'admisi', 'source_ref_id IS NOT' => null])
            ->all()->toList();
        if (!$rows) {
            return;
        }

        $refs = [];
        foreach ($rows as $r) {
            $refs[(int)$r->source_ref_id] = true;
        }
        $registered = [];
        $regs = $this->getTableLocator()->get('Registrations')->find()
            ->select(['polyclinic_queue_id'])
            ->where(['polyclinic_queue_id IN' => array_keys($refs)])
            ->enableHydration(false)
            ->all();
        foreach ($regs as $g) {
            $registered[(int)$g['polyclinic_queue_id']] = true;
        }

        $nowStr = date('Y-m-d H:i:s');
        foreach ($rows as $r) {
            if (isset($registered[(int)$r->source_ref_id])) {
                $this->updateAll(
                    ['is_active' => 0, 'stop_reason' => 'registration_done', 'claimed_at' => null, 'claimed_by' => null, 'modified' => $nowStr],
                    ['id' => $r->id, 'is_active' => 1]
                );
            }
        }
    }

    /** Data untuk tampilan halaman speaker. */
    public function snapshot(): array
    {
        $this->expireOldDays();
        $this->reconcilePoli();
        $this->reconcileAdmisi();
        $todayStart = date('Y-m-d') . ' 00:00:00';
        $now = time();
        $fresh = $now - self::STALE_CLAIM_SECONDS;
        $repeatTotal = max(0, (int)$this->getTableLocator()->get('VoiceCallSettings')->current()->repeat_count);

        $active = [];
        $rows = $this->find()->where(['is_active' => 1])
            ->order(['next_play_at' => 'ASC', 'id' => 'ASC'])->limit(50)->all();
        foreach ($rows as $r) {
            $active[] = [
                'id' => (int)$r->id,
                'source' => $r->source,
                'queue_code' => $r->queue_code,
                'polyclinic_name' => $r->polyclinic_name,
                'destination' => $r->destination,
                'play_count' => (int)$r->play_count,
                'due_in' => max(0, $this->ts($r->next_play_at) - $now),
                'repeat_total' => (int)$r->repeatable === 1 ? $repeatTotal : 0,
                'playing' => $r->claimed_at !== null && $this->ts($r->claimed_at) >= $fresh,
                'created' => $r->created ? $r->created->format('H:i:s') : '',
            ];
        }

        $recent = [];
        $rows = $this->find()->where(['is_active' => 0, 'created >=' => $todayStart])
            ->order(['modified' => 'DESC', 'id' => 'DESC'])->limit(15)->all();
        foreach ($rows as $r) {
            $recent[] = [
                'id' => (int)$r->id,
                'source' => $r->source,
                'queue_code' => $r->queue_code,
                'polyclinic_name' => $r->polyclinic_name,
                'destination' => $r->destination,
                'play_count' => (int)$r->play_count,
                'stop_reason' => $r->stop_reason,
                'created' => $r->created ? $r->created->format('H:i:s') : '',
            ];
        }

        return ['active' => $active, 'recent' => $recent];
    }
}