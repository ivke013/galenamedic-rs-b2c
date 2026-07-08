<?php

namespace PanCode\UserManager\Services;

use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserExportService
{
    public function toCsv(Collection $users, string $filename): StreamedResponse
    {
        $filename .= '.csv';
        return new StreamedResponse(function () use ($users) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($out, [
                __('usermanager::usermanager.user'),
                __('usermanager::usermanager.email'),
                __('usermanager::usermanager.role'),
                __('usermanager::usermanager.two_step'),
                __('usermanager::usermanager.joined_date'),
                __('usermanager::usermanager.address'),
                __('usermanager::usermanager.zip_code'),
                __('usermanager::usermanager.city'),
                __('usermanager::usermanager.country'),
                __('usermanager::usermanager.verified'),
            ]);
            foreach ($users as $user) {
                fputcsv($out, [
                    $user->full_name ?? $user->name ?? '',
                    $user->email,
                    $user->roles->pluck('name')->implode(', '),
                    (method_exists($user, 'hasTwoFactorEnabled') && $user->hasTwoFactorEnabled()) ? __('usermanager::usermanager.enabled') : '-',
                    $user->created_at?->format('Y-m-d H:i'),
                    $user->address ?? '',
                    $user->zip_code ?? '',
                    $user->city ?? '',
                    $user->country ?? '',
                    $user->hasVerifiedEmail() ? __('usermanager::usermanager.enabled') : '-',
                ]);
            }
            fclose($out);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    public function toExcel(Collection $users, string $filename): Response
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(__('usermanager::usermanager.users_list'));

        $headers = [
            __('usermanager::usermanager.user'),
            __('usermanager::usermanager.email'),
            __('usermanager::usermanager.role'),
            __('usermanager::usermanager.two_step'),
            __('usermanager::usermanager.joined_date'),
            __('usermanager::usermanager.address'),
            __('usermanager::usermanager.zip_code'),
            __('usermanager::usermanager.city'),
            __('usermanager::usermanager.country'),
            __('usermanager::usermanager.verified'),
        ];
        $sheet->fromArray($headers, null, 'A1');

        $row = 2;
        foreach ($users as $user) {
            $sheet->fromArray([
                $user->full_name ?? $user->name ?? '',
                $user->email,
                $user->roles->pluck('name')->implode(', '),
                (method_exists($user, 'hasTwoFactorEnabled') && $user->hasTwoFactorEnabled()) ? __('usermanager::usermanager.enabled') : '-',
                $user->created_at?->format('Y-m-d H:i'),
                $user->address ?? '',
                $user->zip_code ?? '',
                $user->city ?? '',
                $user->country ?? '',
                $user->hasVerifiedEmail() ? __('usermanager::usermanager.enabled') : '-',
            ], null, 'A' . $row);
            $row++;
        }

        $writer = new Xlsx($spreadsheet);
        $tempFile = tempnam(sys_get_temp_dir(), 'users_export_');
        $writer->save($tempFile);
        $filename .= '.xlsx';

        return response()->download($tempFile, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function toPdf(Collection $users, string $filename): Response
    {
        $appName = config('app.name');
        $title = __('usermanager::usermanager.users_list');
        $date = now()->format('d.m.Y H:i');
        $header = '<div style="margin-bottom:20px;padding-bottom:15px;border-bottom:2px solid #333;">
            <p style="margin:0 0 8px 0;font-size:12px;color:#888;font-weight:bold;">' . e($appName) . '</p>
            <h1 style="margin:0 0 5px 0;font-size:18px;">' . e($title) . '</h1>
            <p style="margin:0;font-size:11px;color:#666;">' . e($date) . '</p>
        </div>';
        $html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><style>
            table{border-collapse:collapse;width:100%;font-size:11px;}
            th,td{border:1px solid #ddd;padding:6px;text-align:left;}
            th{background:#f5f5f5;font-weight:bold;}
        </style></head><body>' . $header . $this->buildTableHtml($users) . '</body></html>';

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html);
        return $pdf->download($filename . '.pdf');
    }

    private function buildTableHtml(Collection $users): string
    {
        $rows = '<tr><th>' . __('usermanager::usermanager.user') . '</th>';
        $rows .= '<th>' . __('usermanager::usermanager.email') . '</th>';
        $rows .= '<th>' . __('usermanager::usermanager.role') . '</th>';
        $rows .= '<th>' . __('usermanager::usermanager.two_step') . '</th>';
        $rows .= '<th>' . __('usermanager::usermanager.joined_date') . '</th>';
        $rows .= '<th>' . __('usermanager::usermanager.address') . '</th>';
        $rows .= '<th>' . __('usermanager::usermanager.zip_code') . '</th>';
        $rows .= '<th>' . __('usermanager::usermanager.city') . '</th>';
        $rows .= '<th>' . __('usermanager::usermanager.country') . '</th>';
        $rows .= '<th>' . __('usermanager::usermanager.verified') . '</th></tr>';

        foreach ($users as $user) {
            $rows .= '<tr>';
            $rows .= '<td>' . e($user->full_name ?? $user->name ?? '') . '</td>';
            $rows .= '<td>' . e($user->email) . '</td>';
            $rows .= '<td>' . e($user->roles->pluck('name')->implode(', ')) . '</td>';
            $rows .= '<td>' . (method_exists($user, 'hasTwoFactorEnabled') && $user->hasTwoFactorEnabled() ? __('usermanager::usermanager.enabled') : '-') . '</td>';
            $rows .= '<td>' . e($user->created_at?->format('Y-m-d H:i')) . '</td>';
            $rows .= '<td>' . e($user->address ?? '') . '</td>';
            $rows .= '<td>' . e($user->zip_code ?? '') . '</td>';
            $rows .= '<td>' . e($user->city ?? '') . '</td>';
            $rows .= '<td>' . e($user->country ?? '') . '</td>';
            $rows .= '<td>' . ($user->hasVerifiedEmail() ? __('usermanager::usermanager.enabled') : '-') . '</td>';
            $rows .= '</tr>';
        }
        return '<table>' . $rows . '</table>';
    }
}
