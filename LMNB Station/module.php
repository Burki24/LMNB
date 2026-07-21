<?php

declare(strict_types=1);

class LMNBStation extends IPSModuleStrict
{
    private const STATUS_INVALID_CONFIGURATION = 200;

    public function Create(): void
    {
        parent::Create();

        $this->RegisterPropertyString('StationCode', '');
    }

    public function GetCompatibleParents(): string
    {
        return '{"type":"connect","moduleIDs":["{CF4AA9A4-D86A-D71E-4C6D-78099CD7B5A7}"]}';
    }

    public function ReceiveData(string $JSONString): string
    {
        $this->SendDebug(__FUNCTION__, $JSONString, 0);

        return '';
    }

    public function ApplyChanges(): void
    {
        parent::ApplyChanges();

        $stationCode = $this->ReadPropertyString('StationCode');
        if ($stationCode === '' || preg_match('/^[A-Za-z0-9_-]+$/', $stationCode) !== 1) {
            $this->SetStatus(self::STATUS_INVALID_CONFIGURATION);
            return;
        }

        $this->SetStatus(IS_ACTIVE);
    }
}
