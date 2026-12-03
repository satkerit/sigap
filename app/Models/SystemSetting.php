<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Pengaturan aplikasi berbasis key/value yang dapat diubah dari panel Super Admin.
 */
class SystemSetting extends Model
{
    public const GROUP_IDENTITY = 'identity';

    public const GROUP_SLA = 'sla';

    public const GROUP_SECURITY = 'security';

    public const GROUP_DOCUMENTS = 'documents';

    /**
     * Urutan & label tab pada panel pengaturan.
     *
     * @var array<string, string>
     */
    public const GROUPS = [
        self::GROUP_IDENTITY => 'Identitas Aplikasi',
        self::GROUP_SLA => 'Parameter SLA & Bisnis',
        self::GROUP_SECURITY => 'Kebijakan Keamanan',
        self::GROUP_DOCUMENTS => 'Format Dokumen & Penomoran',
    ];

    protected $fillable = [
        'group',
        'key',
        'label',
        'value',
        'type',
        'description',
    ];

    /**
     * Seluruh pengaturan, diindeks berdasarkan key.
     *
     * @return Collection<string, self>
     */
    public static function allKeyed(): Collection
    {
        return static::query()->orderBy('id')->get()->keyBy('key');
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $setting = static::query()->where('key', $key)->first();

        return $setting?->typedValue() ?? $default;
    }

    public function typedValue(): mixed
    {
        return match ($this->type) {
            'integer' => (int) $this->value,
            'boolean' => filter_var($this->value, FILTER_VALIDATE_BOOLEAN),
            default => $this->value,
        };
    }

    /**
     * Menyusun nomor dokumen berdasarkan format yang tersimpan.
     *
     * Placeholder yang didukung: {prefix}, {code}, {account}, {year}, {month}, {day}.
     */
    public static function documentNumber(string $type, string $account, ?CarbonInterface $date = null): string
    {
        $date ??= now();
        $prefix = (string) static::get('document.number_prefix', 'SGL');
        $format = (string) static::get("document.{$type}_format", '{prefix}/{code}/{account}/{year}');

        return strtr($format, [
            '{prefix}' => $prefix,
            '{code}' => $type === 'cutloss' ? 'CL' : 'BA',
            '{account}' => $account,
            '{year}' => $date->format('Y'),
            '{month}' => $date->format('m'),
            '{day}' => $date->format('d'),
        ]);
    }
}
