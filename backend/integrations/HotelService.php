<?php
declare(strict_types=1);
namespace Tour\Integrations;

final class HotelService extends ServiceDefinition
{
    public function operations(): array
    {
        $stay = ['id'=>'text','check_in'=>'date','check_out'=>'date','guests'=>'integer'];
        return ['search'=>['location'=>'text'], 'details'=>['id'=>'text'],
            'availability'=>$stay, 'reserve'=>$stay, 'status'=>['id'=>'text']];
    }
}
