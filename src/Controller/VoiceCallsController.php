<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Table\VoiceAnnouncementsTable;

/**
 * Pusat panggilan suara untuk satu speaker (device admisi).
 * Halaman /voice-calls dibuka di PC admisi dan memutar semua panggilan
 * (admisi + poli) satu per satu dengan jeda.
 */
class VoiceCallsController extends AppController
{
    public function initialize(): void
    {
        parent::initialize();
        $this->loadModel('VoiceAnnouncements');
        $this->loadModel('VoiceCallSettings');
    }

    public function index()
    {
        $settings = $this->VoiceCallSettings->current();
        $this->set(compact('settings'));
    }

    public function saveSettings()
    {
        $this->request->allowMethod(['post']);
        $d = $this->request->getData();
        $s = $this->VoiceCallSettings->current();
        $s->set([
            'gap_seconds' => max(1, min(30, (int)($d['gap_seconds'] ?? 3))),
            'repeat_count' => max(0, min(20, (int)($d['repeat_count'] ?? 3))),
            // interval diisi dalam menit + detik, disimpan sebagai total detik
            'repeat_interval_seconds' => max(10, min(3600, ((int)($d['interval_minutes'] ?? 0) * 60) + (int)($d['interval_seconds'] ?? 0))),
            'repeat_admisi' => !empty($d['repeat_admisi']) ? 1 : 0,
            'speech_rate' => max(0.5, min(1.5, (float)($d['speech_rate'] ?? 0.9))),
            'modified' => date('Y-m-d H:i:s'),
        ]);

        if ($this->VoiceCallSettings->save($s)) {
            $this->Flash->success(__('Pengaturan suara disimpan.'));
        } else {
            $this->Flash->error(__('Pengaturan suara gagal disimpan.'));
        }

        return $this->redirect(['action' => 'index']);
    }

    /** Dipoll halaman speaker untuk menampilkan antrean & riwayat. */
    public function state()
    {
        $this->request->allowMethod(['get']);

        return $this->jsonOut(['success' => true] + $this->VoiceAnnouncements->snapshot());
    }

    /** Ambil pengumuman berikutnya yang boleh diputar sekarang. */
    public function claim()
    {
        $this->request->allowMethod(['post']);
        $token = substr((string)$this->request->getData('token'), 0, 64);
        $s = $this->VoiceCallSettings->current();
        $settings = [
            'gap_seconds' => (int)$s->gap_seconds,
            'speech_rate' => (float)$s->speech_rate,
        ];
        if ($token === '') {
            return $this->jsonOut(['success' => false, 'item' => null, 'settings' => $settings], 400);
        }

        $row = $this->VoiceAnnouncements->claimNext($token);

        return $this->jsonOut([
            'success' => true,
            'item' => $row ? [
                'id' => (int)$row->id,
                'source' => $row->source,
                'queue_code' => $row->queue_code,
                'polyclinic_name' => $row->polyclinic_name,
                'destination' => $row->destination,
                'message' => $row->message,
                'play_count' => (int)$row->play_count,
            ] : null,
            'settings' => $settings,
        ]);
    }

    /** Suara selesai diputar. */
    public function done($id = null)
    {
        $this->request->allowMethod(['post']);
        $token = substr((string)$this->request->getData('token'), 0, 64);
        $ok = $this->VoiceAnnouncements->complete((int)$id, $token);

        return $this->jsonOut(['success' => $ok]);
    }

    /** Hentikan pengulangan satu panggilan secara manual. */
    public function stop($id = null)
    {
        $this->request->allowMethod(['post']);
        $this->VoiceAnnouncements->stop((int)$id);

        return $this->jsonOut(['success' => true]);
    }

    /** Dipakai halaman Pendaftaran (admisi) saat tombol Panggil ditekan. */
    public function enqueue()
    {
        $this->request->allowMethod(['post']);
        $d = $this->request->getData();

        $code = trim((string)($d['queue_code'] ?? ''));
        if (($d['source'] ?? '') !== 'admisi' || $code === '') {
            return $this->jsonOut(['success' => false, 'message' => 'Data panggilan tidak lengkap.'], 400);
        }

        $dest = (string)preg_replace('/[^\p{L}\p{N}\s]/u', '', (string)($d['destination'] ?? 'admisi satu'));
        $dest = trim(mb_substr($dest, 0, 40));
        if ($dest === '') {
            $dest = 'admisi satu';
        }
        $queueId = (int)($d['queue_id'] ?? 0);
        $settings = $this->VoiceCallSettings->current();

        $message = 'Nomor antrean ' . VoiceAnnouncementsTable::speakableCode($code) . ', silakan menuju ' . $dest . '.';
        $id = $this->VoiceAnnouncements->enqueue(
            'admisi',
            $queueId > 0 ? $queueId : null,
            $code,
            $message,
            null,
            $dest,
            !empty($settings->repeat_admisi)
        );

        return $this->jsonOut(['success' => true, 'id' => $id]);
    }

    private function jsonOut(array $data, int $status = 200)
    {
        $this->autoRender = false;

        return $this->response
            ->withStatus($status)
            ->withType('application/json')
            ->withStringBody((string)json_encode($data, JSON_UNESCAPED_UNICODE));
    }
}