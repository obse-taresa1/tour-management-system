<?php
declare(strict_types=1);
namespace Tour\Integrations;

final class TaxiService extends ServiceDefinition
{
    public function operations(): array
    {
        $trip = ['pickup'=>'text','destination'=>'text','passengers'=>'integer'];
        return ['search'=>$trip, 'availability'=>$trip, 'reserve'=>$trip, 'status'=>['id'=>'text']];
    }
}
