<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\AssistDevice;
use App\Models\User;
use App\Models\Assist;
use Rats\Zkteco\Lib\ZKTeco;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AssistController extends Controller
{
 public function ReplyAssistAut(){
    // return 'joli';
        $goals = [];
        $fails = [];
        $report = [];
        $device = AssistDevice::where('id',16)->first();
        // $device = AssistDevice::where('id',1)->first();
        // return $device;
        $inicio = microtime(true);
        echo 'actualizando '.$device->nick_name." \n";
        $zk = new ZKTeco($device->ip);
        $exist = Assist::with('user')->where('_device',$device->id)->get()->toArray();
        $rexist  = array_map(function($val)
        { return [
                'auid'=>$val['auid'],
                'id'=>$val['user']['RC_id'],
                'state'=>$val['_class'],
                'timestamp'=>$val['register'],
                'type'=>$val['_type']
            ];
        },$exist);

        if($zk->connect()){
                $assists = $zk->getAttendance();
            if($assists){
                $dev = array_map(function($val){return implode(',',$val);},$assists);
                $dba = array_map(function($val){return implode(',',(array)$val);},$rexist);
                $diff = array_diff($dev, $dba);
                $vdiff = array_values($diff);
                $diferencias = array_map(function($val){ return explode(',',$val);} ,$vdiff);
                // return $diferencias;
                if($diferencias){
                    foreach($diferencias as $assist){
                        $user = User::where('RC_id',$assist[1])->first();
                        if($user){
                            $report [] = [
                                "auid" => $assist['0'],//id checada checador
                                "register" => $assist['3'], //horario
                                "_user" => $user->id,//id del usuario
                                "_store"=> $device->_store,
                                "_type"=>$assist['4'],//entrada y salida
                                "_class"=>$assist['2'],//condedo o contrasena
                                "_device"=>$device->id,
                            ];
                        }
                    }
                    //quitar cuando ya se va a insertar
                    $insert = Assist::insert($report);
                    // return $report;
                    if($insert){
                        $goals = $device->nick_name." se insertaron ".count($report)." registros";
                    }else{
                        $fails = $device->nick_name."no se insertaron ".count($report)." registros";
                    }
                }else{
                    $goals = $device->nick_name." No hay registros";
                }
            }else{
                $goals = $device->nick_name."No hay resgistros";
            }
            $termino = microtime(true);
            $zk->disconnect();
            $res = ["goals"=>$goals, "fails"=>$fails , "Dispositivo" => $device->nick_name, 'tiempo'=>round($termino-$inicio,2)];
            echo json_encode($res)." \n";
            // return $res;
        }else{
            $termino = microtime(true);
            $message = 'El dispositivo '.$device->nick_name.' no tiene conexion :('." \n";
            $msg = $this->msg($message);
            if($msg){
                echo 'Mensaje Enviado'.' tiempo :'.round($termino-$inicio)." \n";
            }else{
                echo 'No se envio el mensaje'." \n";
            }
        }
        $goals=[];
        $fails=[];
        $report=[];

    }

}
