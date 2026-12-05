<?php

namespace App\Http\Controllers;

use App\Models\Country;
use App\Models\Province;
use App\Models\City;

abstract class Controller
{
    public function __construct()
    {
       
    }
    //
    public function getNumericArray(){
        $array = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10];
        return $array;
    }
    public function housetypeoptions(){
        $array = ['Basement','1st Floor','Full House(Apartment)'];
        return $array;
    }
    public function washingMachineoptions(){
        $array = ['Yes','No','shared'];
        return $array;
    }
    public function separateEntoptions(){
        $array = ['1'=>'Yes','0'=>'No'];
        return $array;
    }
    public function Basementoptions(){
        $array = ['Normal','Walkout'];
        return $array;
    }
    public function propertyTypeoptions(){
        $array = ['House','Apartment'];
        return $array;
    }
    public function getcountries()
    {
            return $Countries = Country::where('id', '1')->get();
        
        
    }
    public function getProvinces($countryId='')
    {
        if($countryId!=''){
            $provinces = Province::where('country_id', $countryId)->get();
            return response()->json($provinces);
        }else{
            return $provinces = Province::all();
        }
        
    }

    public function getCities($provinceId='')
    {
        if($provinceId!=''){
            $cities = City::where('province_id', $provinceId)->get();
            return response()->json($cities);
        }else{
            return $cities = City::all();
        }
    }
}
