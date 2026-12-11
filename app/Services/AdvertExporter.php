<?php

namespace App\Services;

use App\Models\Advert;
use App\Models\ExportLog;
use App\Models\User;
use App\Queries\AdvertListQuery;
use App\Support\LocalDate;
use App\Support\Phone;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * CSV-выгрузка списка объявлений.
 *
 * - Те же фильтры и сортировка, что на странице, но все страницы сразу.
 * - Данные отдаются потоком (streamDownload) и читаются из БД порциями,
 *   поэтому 50 000 строк выгружаются при memory_limit=128M.
 * - UTF-8 с BOM (чтобы Excel узнал кодировку), разделитель и формат даты — по варианту.
 */
class AdvertExporter
{
    private const HEADERS = [
        'ID', 'Заголовок', 'Категория', 'Цена', 'Статус', 'Телефон автора',
        'Email автора', 'Текст', 'Дата размещения', 'Активные услуги',
    ];

    public function __construct(private readonly AdvertListQuery $listQuery) {}

    public function download(array $filters, User $moderator): StreamedResponse
    {
        $filename = 'export_adverts_'.now(LocalDate::timezone())->format('Y-m-d_H-i').'.csv';

        return response()->streamDownload(function () use ($filters, $moderator) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM
            $this->writeRow($out, self::HEADERS);

            $rows = 0;
            foreach ($this->listQuery->lazyInOrder($filters) as $advert) {
                $this->writeRow($out, $this->toRow($advert));
                $rows++;
            }

            fclose($out);

            ExportLog::create([
                'user_id' => $moderator->id,
                'filters' => $filters,
                'rows_count' => $rows,
            ]);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function toRow(Advert $advert): array
    {
        return [
            $advert->id,
            $advert->title,
            $advert->category_path,
            $advert->price,
            $advert->status->label(),
            Phone::format($advert->author_phone),
            $advert->author_email,
            $advert->body,
            LocalDate::format($advert->published_at, config('adverts.export.date_format')),
            $advert->active_service_codes ?? '',
        ];
    }

    /**
     * fputcsv берёт поле в кавычки, если в нём есть разделитель, кавычка или перенос строки,
     * а кавычки внутри удваивает ("как новый" → ""как новый""), как требует RFC 4180.
     * escape = '' отключает нестандартное экранирование обратным слешем.
     */
    private function writeRow($out, array $row): void
    {
        fputcsv($out, $row, config('adverts.export.delimiter'), '"', '');
    }
}
