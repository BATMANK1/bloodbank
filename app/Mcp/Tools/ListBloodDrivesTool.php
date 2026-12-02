<?php

namespace App\Mcp\Tools;

use App\Models\BloodDrive;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list-blood-drives')]
#[Description('Upcoming blood drives (planned or active, not ended yet) with place, time window and free places. Only active drives with free places take bookings.')]
#[IsReadOnly]
class ListBloodDrivesTool extends BloodBankTool
{
    protected string $permission = 'drives.view';

    public function handle(Request $request): ResponseFactory
    {
        $this->authorizedUser($request);

        $rows = BloodDrive::upcoming()->withBookedCount()->orderBy('starts_at')->get()
            ->map(fn (BloodDrive $drive) => [
                'id' => $drive->id,
                'title' => $drive->title,
                'location' => $drive->location,
                'city' => $drive->city,
                'starts_at' => $drive->starts_at->format('Y-m-d H:i'),
                'ends_at' => $drive->ends_at->format('Y-m-d H:i'),
                'status' => $drive->status->value,
                'places_left' => max(0, $drive->capacity - $drive->booked_count),
            ])->all();

        $text = $rows === []
            ? 'There are no upcoming blood drives.'
            : collect($rows)->map(fn (array $d) => "#{$d['id']} {$d['title']} – {$d['location']}, {$d['city']}, {$d['starts_at']} to {$d['ends_at']}, {$d['status']}, {$d['places_left']} places left")->implode("\n");

        return $this->reply($text, ['drives' => $rows]);
    }
}
