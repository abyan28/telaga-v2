<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Audit log append-only (BR-AUD-001..003): baris hanya dapat ditambah lewat AuditLogger.
 * Pembaruan dan penghapusan ditolak di tingkat model; tidak ada endpoint ubah/hapus.
 */
class AuditLog extends Model
{
    protected $table = 'audit_log';

    protected $primaryKey = 'id_audit_log';

    public $timestamps = false;

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'waktu' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('Audit log bersifat append-only dan tidak dapat diubah.');
        });

        static::deleting(function (): never {
            throw new LogicException('Audit log bersifat append-only dan tidak dapat dihapus.');
        });
    }
}
