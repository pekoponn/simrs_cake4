<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;

class VoiceCallSettingsTable extends Table
{
    public const DEFAULTS = [
        'gap_seconds' => 3,
        'repeat_minutes' => 3,
        'repeat_interval_seconds' => 60,
        'repeat_admisi' => 0,
        'speech_rate' => 0.9,
    ];

    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('voice_call_settings');
        $this->setPrimaryKey('id');
    }

    /** Ambil satu-satunya baris pengaturan (dibuat otomatis kalau belum ada). */
    public function current()
    {
        $row = $this->find()->order(['id' => 'ASC'])->first();
        if (!$row) {
            $row = $this->newEmptyEntity();
            $row->set(self::DEFAULTS + ['modified' => date('Y-m-d H:i:s')]);
            $this->saveOrFail($row);
        }

        return $row;
    }
}