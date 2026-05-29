<?php

namespace App\Services;

use App\Models\HeliosUser;
use App\Models\InventoryItem;
use Illuminate\Support\Facades\File;
use RuntimeException;

class ArduinoSketchService
{
    public function generateForUser(HeliosUser $user, InventoryItem $item): string
    {
        $templatePath = $this->resolveTemplatePath();
        $template = File::get($templatePath);

        $userId = (int) ($user->id_user ?? 0);
        $itemId = (int) ($item->id_item ?? 0);

        if ($userId <= 0) {
            throw new RuntimeException('No se pudo identificar el ID del usuario para generar el archivo Arduino.');
        }

        if ($itemId <= 0) {
            throw new RuntimeException('No se pudo identificar el ID del dispositivo para generar el archivo Arduino.');
        }

        $content = $this->applyTemplateVariables($template, $user, $item);

        $directory = storage_path('app/public/arduino/generated');

        if (! File::isDirectory($directory)) {
            File::makeDirectory($directory, 0775, true);
        }

        $filename = 'helios_user_' .
            $userId .
            '_item_' .
            $itemId .
            '_' .
            now()->format('Ymd_His') .
            '.ino';

        $path = $directory . DIRECTORY_SEPARATOR . $filename;

        File::put($path, $content);

        return $path;
    }

    private function resolveTemplatePath(): string
    {
        $candidates = [
            storage_path('app/arduino/templates/Lora_ArduinoMega2560_Emisor_NEO6M_MQ4_7_8_MAX30102_v3.ino'),
            storage_path('app/arduino/templates/template.ino'),
            storage_path('app/arduino/template.ino'),
        ];

        foreach ($candidates as $candidate) {
            if (File::isFile($candidate)) {
                return $candidate;
            }
        }

        $templates = glob(storage_path('app/arduino/templates/*.ino')) ?: [];

        if (! empty($templates)) {
            return $templates[0];
        }

        throw new RuntimeException(
            'Plantilla .ino no encontrada. Copia el archivo Arduino a storage/app/arduino/templates/Lora_ArduinoMega2560_Emisor_NEO6M_MQ4_7_8_MAX30102_v3.ino'
        );
    }

    private function applyTemplateVariables(string $template, HeliosUser $user, InventoryItem $item): string
    {
        $userId = (string) ((int) ($user->id_user ?? 0));
        $itemId = (string) ((int) ($item->id_item ?? 0));

        $userName = trim((string) (($user->nom_user ?? '') . ' ' . ($user->apel_user ?? '')));
        $userName = $userName !== '' ? $userName : ('Usuario ' . $userId);

        $deviceName = (string) ($item->nombre ?? ('Dispositivo ' . $itemId));

        $content = strtr($template, [
            '{{ID_USER}}' => $userId,
            '{{USER_ID}}' => $userId,
            '{{id_user}}' => $userId,
            '{{user_id}}' => $userId,
            '__ID_USER__' => $userId,
            '__USER_ID__' => $userId,
            '%%ID_USER%%' => $userId,
            '%%USER_ID%%' => $userId,

            '{{ID_ITEM}}' => $itemId,
            '{{DEVICE_ID}}' => $itemId,
            '{{id_item}}' => $itemId,
            '{{device_id}}' => $itemId,
            '__ID_ITEM__' => $itemId,
            '__DEVICE_ID__' => $itemId,
            '%%ID_ITEM%%' => $itemId,
            '%%DEVICE_ID%%' => $itemId,

            '{{USER_NAME}}' => $this->arduinoString($userName),
            '{{DEVICE_NAME}}' => $this->arduinoString($deviceName),
            '__USER_NAME__' => $this->arduinoString($userName),
            '__DEVICE_NAME__' => $this->arduinoString($deviceName),
        ]);

        /*
         * Reemplazo adicional para plantillas que usan constantes en vez de placeholders.
         */
        $content = preg_replace(
            '/(const\s+(?:int|long|unsigned\s+long)\s+(?:ID_USER|USER_ID|id_user|user_id)\s*=\s*)\d+(\s*;)/',
            '${1}' . $userId . '$2',
            $content
        ) ?? $content;

        $content = preg_replace(
            '/(#define\s+(?:ID_USER|USER_ID|id_user|user_id)\s+)\d+/',
            '${1}' . $userId,
            $content
        ) ?? $content;

        $content = preg_replace(
            '/(\b(?:ID_USER|USER_ID|id_user|user_id)\s*=\s*)\d+(\s*;)/',
            '${1}' . $userId . '$2',
            $content
        ) ?? $content;

        $content = preg_replace(
            '/(const\s+(?:int|long|unsigned\s+long)\s+(?:ID_ITEM|DEVICE_ID|id_item|device_id)\s*=\s*)\d+(\s*;)/',
            '${1}' . $itemId . '$2',
            $content
        ) ?? $content;

        $content = preg_replace(
            '/(#define\s+(?:ID_ITEM|DEVICE_ID|id_item|device_id)\s+)\d+/',
            '${1}' . $itemId,
            $content
        ) ?? $content;

        return "// Archivo generado por Helios One v5\n" .
            "// Usuario ID: {$userId}\n" .
            "// Dispositivo ID: {$itemId}\n" .
            "// Fecha: " . now()->format('Y-m-d H:i:s') . "\n\n" .
            $content;
    }

    private function arduinoString(string $value): string
    {
        return addcslashes($value, "\\\"");
    }
}
