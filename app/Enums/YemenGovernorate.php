<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * المحافظات اليمنية المعتمدة في منصة رف.
 *
 * 🟩 من وثيقة SRA: القسم 7.1 والجداول الجغرافية.
 */
enum YemenGovernorate: string implements HasLabel
{
    case Sanaa = 'صنعاء';
    case Aden = 'عدن';
    case Taiz = 'تعز';
    case Hodeidah = 'الحديدة';
    case Ibb = 'إب';
    case Hadramout = 'حضرموت';
    case Dhamar = 'ذمار';
    case Marib = 'مأرب';
    case Amran = 'عمران';
    case AlMahwit = 'المحويت';
    case Dhale = 'الضالع';
    case AlJawf = 'الجوف';
    case Socotra = 'سقطرى';
    case Abyan = 'أبين';
    case Lahj = 'لحج';
    case AlBayda = 'البيضاء';
    case Hajjah = 'حجة';
    case Raymah = 'ريمة';
    case AlMahrah = 'المهرة';
    case Shabwah = 'شبوة';

    public function label(): string
    {
        return $this->value;
    }

    public function getLabel(): ?string
    {
        return $this->value;
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn ($g) => [$g->value => $g->value])->all();
    }
}

