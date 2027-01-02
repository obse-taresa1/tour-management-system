<?php
declare(strict_types=1);
namespace Tour\Integrations;

final class RestaurantService extends ServiceDefinition
{
    public function operations(): array
    {
        $table = ['id'=>'text','date'=>'date','time'=>'time','party_size'=>'integer'];
        return ['search'=>['location'=>'text'], 'details'=>['id'=>'text'],
            'availability'=>$table, 'reserve'=>$table, 'status'=>['id'=>'text']];
    }
}
