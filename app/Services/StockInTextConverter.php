<?php

namespace App\Services;

class StockInTextConverter
{
    public function fromMainUnitOnly(int $quantity, string $mainUnitName): string
    {
        return "{$quantity} {$mainUnitName}";
    }

    public function fromAvailableStock(
        int $availableStock,
        string $mainUnitName,
        ?string $subUnitName,
        ?int $relatedByValue,
    ): string {
        if (blank($subUnitName) || blank($relatedByValue)) {
            return $this->fromMainUnitOnly($availableStock, $mainUnitName);
        }

        return $this->fromSubUnitTotal(
            $availableStock,
            $relatedByValue,
            $mainUnitName,
            $subUnitName,
        );
    }

    public function fromSubUnitTotal(
        int $totalInSubUnits,
        int $piecesPerMainUnit,
        string $mainUnitName,
        string $subUnitName,
    ): string {
        if ($piecesPerMainUnit < 1) {
            return "{$totalInSubUnits} {$subUnitName}";
        }

        $mainQuantity = intdiv($totalInSubUnits, $piecesPerMainUnit);
        $subQuantity = $totalInSubUnits % $piecesPerMainUnit;

        return $this->formatMainAndSubRemainder(
            $mainQuantity,
            $subQuantity,
            $mainUnitName,
            $subUnitName,
        );
    }

    public function fromMainAndSubQuantities(
        int $mainQuantity,
        int $subQuantity,
        int $piecesPerMainUnit,
        string $mainUnitName,
        string $subUnitName,
    ): string {
        $totalInSubUnits = ($mainQuantity * $piecesPerMainUnit) + $subQuantity;

        return $this->fromSubUnitTotal(
            $totalInSubUnits,
            $piecesPerMainUnit,
            $mainUnitName,
            $subUnitName,
        );
    }

    public function formatMainAndSubRemainder(
        int $mainQuantity,
        int $subQuantity,
        string $mainUnitName,
        string $subUnitName,
    ): string {
        if ($subQuantity > 0) {
            return "{$mainQuantity} {$mainUnitName} {$subQuantity} {$subUnitName}";
        }

        return "{$mainQuantity} {$mainUnitName}";
    }
}
