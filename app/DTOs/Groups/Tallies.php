<?php

namespace App\DTOs\Groups;

final readonly class Tallies
{
    /**
     * @param  array<string, GarmentTally>  $byGarment
     */
    public function __construct(public array $byGarment) {}

    public function for(string $garmentId): GarmentTally
    {
        return $this->byGarment[$garmentId] ?? new GarmentTally($garmentId, 0, 0, null);
    }

    /**
     * @return array<string, array{yes: int, no: int, mine: int|null}>
     */
    public function toArray(): array
    {
        $result = [];

        foreach ($this->byGarment as $garmentId => $tally) {
            $result[$garmentId] = [
                'yes' => $tally->yes,
                'no' => $tally->no,
                'mine' => $tally->mine,
            ];
        }

        return $result;
    }
}
