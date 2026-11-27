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
 *  -> dijadwalkan ulang (next_play_at) selama masih dalam batas waktu ulang,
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
        $settings = $this->getTableLocator()->get('VoiceCallSettings')->current();
        $now = time();
        $nowStr = date('Y-m-d H:i:s', $now);

        if ($refId !== null) {
            $this->updateAll(
                ['is_active' => 0, 'stop_reason' => 'replaced', 'modified' => $nowStr],
                ['source' => $source, 'source_ref_id' => $refId, 'is_active' => 1]
            );
        }

        $minutes = (int)$settings->repeat_minutes;
        $repeatUntil = ($repeatable && $minutes > 0) ? date('Y-m-d H:i:s', $now + $minutes * 60) : null;

        $row = $this->newEmptyEntity();
        $row->set([
            'source' => $source,
            'source_ref_id' => $refId,
            'queue_code' => $queueCode,
            'polyclinic_name' => $polyclinic,
            'destination' => $destination,
            'message' => $message,
            'is_active' => 1,
            'repeatable' => $repeatUntil !== null ? 1 : 0,
            'repeat_until' => $repeatUntil,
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
                return 'patient_arrived';
            }
        }

        $now = time();
        if ((int)$row->play_count > 0 && $row->repeat_until !== null && $this->ts($row->repeat_until) < $now) {
            return 'repeat_expired';
        }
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
        $interval = max(15, (int)$settings->repeat_interval_seconds);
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
            $until = $row->repeat_until ? $this->ts($row->repeat_until) : 0;
            if ((int)$row->repeatable === 1 && $until >= $now + $interval) {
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

    /** Data untuk tampilan halaman speaker. */
    public function snapshot(): array
    {
        $now = time();
        $fresh = $now - self::STALE_CLAIM_SECONDS;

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
                'remaining' => $r->repeat_until ? max(0, $this->ts($r->repeat_until) - $now) : null,
                'playing' => $r->claimed_at !== null && $this->ts($r->claimed_at) >= $fresh,
                'created' => $r->created ? $r->created->format('H:i:s') : '',
            ];
        }

        $recent = [];
        $rows = $this->find()->where(['is_active' => 0])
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