<?php

namespace App\Services;

use App\Models\Equipment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Geräte-Verwaltung der Nutzerin (Anlegen, Bearbeiten, Löschen).
 */
class EquipmentService
{
    /**
     * @param  array{name: string, slug: string, description?: string|null, is_active?: bool}  $data
     */
    public function create(User $user, array $data): Equipment
    {
        return $user->devices()->create([
            'name' => $data['name'],
            'short_name' => Str::limit($data['name'], 22, '…'),
            'slug' => $data['slug'],
            'description' => $data['description'] ?? null,
            'is_active' => $data['is_active'] ?? true,
            'glyph' => Equipment::CUSTOM_GLYPH,
            'sort_order' => (int) $user->devices()->max('sort_order') + 1,
        ]);
    }

    /**
     * @param  array{name: string, slug: string, description?: string|null, is_active?: bool}  $data
     */
    public function update(Equipment $device, array $data): Equipment
    {
        $nameChanged = $device->name !== $data['name'];

        $device->update([
            'name' => $data['name'],
            'short_name' => $nameChanged ? Str::limit($data['name'], 22, '…') : $device->short_name,
            'slug' => $data['slug'],
            'description' => $data['description'] ?? null,
            'is_active' => $data['is_active'] ?? $device->is_active,
        ]);

        return $device;
    }

    /**
     * Löscht ein Gerät. Eigene Übungen, die es benötigen, werden archiviert
     * (keine verwaisten Referenzen, Trainingshistorie bleibt erhalten).
     *
     * @return int Anzahl archivierter Übungen
     */
    public function delete(Equipment $device): int
    {
        return DB::transaction(function () use ($device): int {
            $exerciseIds = $device->exercises()->whereNotNull('exercises.user_id')->pluck('exercises.id')
                ->merge($device->mainExercises()->whereNotNull('user_id')->pluck('id'))
                ->unique();

            $archived = DB::table('exercises')
                ->whereIn('id', $exerciseIds)
                ->whereNull('archived_at')
                ->update(['archived_at' => now(), 'equipment_id' => null, 'updated_at' => now()]);

            DB::table('equipment_exercise')->where('equipment_id', $device->id)->delete();
            $device->delete();

            return $archived;
        });
    }
}
