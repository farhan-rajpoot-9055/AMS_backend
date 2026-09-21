<?php

namespace App\Services;
use App\Rules\Contact\StateValidation;
use App\Rules\Contact\CountryValidation;
use Illuminate\Support\Facades\Validator;

class ImportHelper
{
    /**
     * Provides map and unmapped fields array
     *
     * @param array $csvMap
     * @return array
     */
    public function mapHelper($csvMap)
    {
        $map = [];
        $unmappedFields = [];
        //$duplicateMatch = [];
        //dd($csvMap);

        foreach ($csvMap as $key => $value) {
            $value = trim($value);
            if ($value == null) {
                if($key != "Billing Zip Code" && $key != "Shipping Zip Code"){
                  $unmappedFields[] = $key;
                  continue;
                }else{
                  continue;
                }
            }

            /*if (in_array($value, $duplicateMatch)) {
                abort(422, 'Same Column header has been used with multiple columns');
            }

            $map[$value] = $key;
            $duplicateMatch[] = $value;*/
            $map[$key] = $value;

        }

        return [
            'map' => $map,
            'unmappedFields' => $unmappedFields
        ];
    }

    /**
     * Check required fields
     *
     * @param array $requiredColumns
     * @param array $unmappedFields
     */
    public function requiredColumnsCheck($requiredColumns, $unmappedFields)
    {
        foreach ($unmappedFields as $value) {
            $value = trim($value);
            if (in_array($value, $requiredColumns)) {
                abort(422, 'Required fields are empty');
            }
        }
    }

    /**
     * Check required fields with detailed field information
     *
     * @param array $requiredColumns
     * @param array $unmappedFields
     */
    public function requiredColumnsCheckWithDetails($requiredColumns, $unmappedFields)
    {
        $messages = [];

        foreach ($unmappedFields as $value) {
            $value = trim($value);
            if (in_array($value, $requiredColumns)) {
                $messages[] = [$value . ' field is required'];
            }
        }

        if (count($messages)) {
            abort(422, json_encode($messages));
        }
    }

    /**
     * Make data using map
     *
     * @param array $map
     * @param array $csvRow
     * @return array
     */
    public function makeDataUsingMap($map, $csvRow, $importType = "seebiz")
    {
        $data = [];
        //dd($csvRow);
        if($importType == "seebiz" || $importType == "zoho"){
          foreach ($csvRow as $key => $value) {
            if($importType == "zoho"){
              if($key === "Email"){
                $data[$map[$key]] = trim(str_replace('&char(10)&', ' ', $csvRow["EmailID"]));
              }
              if($key === "Phone"){
                $data["Work Phone"] = trim(str_replace('&char(10)&', ' ', $value));
              }
              if($key === "MobilePhone"){
                $data["Mobile"] = trim(str_replace('&char(10)&', ' ', $value));
              }
              if($key === "Billing Address"){
                $data["Billing Street"] = trim(str_replace('&char(10)&', ' ', $value));
              }
              if($key === "Billing Code"){
                $data["Billing Zip Code"] = trim(str_replace('&char(10)&', ' ', $value));
              }
              if($key === "Shipping Address"){
                $data["Shipping Street"] = trim(str_replace('&char(10)&', ' ', $value));
              }
              if($key === "Shipping Code"){
                $data["Shipping Zip Code"] = trim(str_replace('&char(10)&', ' ', $value));
              }
              if($key === "Skype Identity"){
                $data["Skype"] = trim(str_replace('&char(10)&', ' ', $value));
              }
              if($key === "Notes"){
                $data["Note"] = trim(str_replace('&char(10)&', ' ', $value));
              }
              if($key === "Package Weight"){
                $data["Package Weight"] = trim(str_replace('&char(10)&', ' ', $value));
              }
              if($key === "Package Length"){
                $data["Package Length"] = trim(str_replace('&char(10)&', ' ', $value));
              }
              if($key === "Package Width"){
                $data["Package Width"] = trim(str_replace('&char(10)&', ' ', $value));
              }
              if($key === "Package Height"){
                $data["Package Height"] = trim(str_replace('&char(10)&', ' ', $value));
              }
              if($key === "Preferred Vendor"){
                $data["Vendor"] = trim(str_replace('&char(10)&', ' ', $value));
              }
              if($key === "Tax Percentage"){
                $data["Tax Rate"] = trim(str_replace('&char(10)&', ' ', $value));
              }
            }

            if($key == "Contact Type" && $importType == "zoho"){
              if(strtolower($value) == "supplier"){
                $data[$key] = "vendor";
              }else{
                $data[$key] = "customer";
              }
            }

            if (array_key_exists($key, $map)) {
              $data[$map[$key]] = trim(str_replace('&char(10)&', ' ', $csvRow[$key]));
            }
            //dd($map);
            if(!isset($map["SKU"])){
              if (!isset($csvRow["Contact Type"]) && $map["Contact Type"] == "Supplier" && $importType == "zoho") {
                $data["Contact Type"] = "vendor";
              }
            }

          }
          //dd($data);
        }
        else if($importType == "quickbookc"){
          //dd($map);
          //dd($csvRow);
          if(!isset($map["Item Name"])) {
            foreach ($csvRow as $key => $value) {
              //dd($key);
              //dd($key."------->".$value."<br />");
              $salu = null;
              $first = null;
              $last = null;
              if ($key == "Customer" || $key == "Supplier") {
                $temp_name = explode(' ', $csvRow[$key]);
                $solutations = ['Mr', 'Mrs', 'Ms', 'Miss', 'Dr', 'Prof'];
                if (in_array($temp_name[0], $solutations)) {
                  $salu = $temp_name[0];
                }

                if ($salu == null) {
                  if ($temp_name[0] != null) {
                    $first = $temp_name[0];
                  }
                } else {
                  if (isset($temp_name[1])) {
                    if ($temp_name[1] != null) {
                      $first = $temp_name[1];
                    }
                  }
                }

                if ($salu == null) {
                  for ($i = 1; $i <= count($temp_name); $i++) {
                    if (isset($temp_name[$i])) {
                      if ($temp_name[$i] != null) {
                        if ($last == null) {
                          $last = $temp_name[$i];
                        } else {
                          $last = $last . " " . $temp_name[$i];
                        }
                      }
                    }
                  }
                } else {
                  for ($i = 2; $i <= count($temp_name); $i++) {
                    if (isset($temp_name[$i])) {
                      if ($temp_name[$i] != null) {
                        if ($last == null) {
                          $last = $temp_name[$i];
                        } else {
                          $last = $last . " " . $temp_name[$i];
                        }
                      }
                    }
                  }
                }
              }
              //return $salu."---->".$first."---->".$last;
              foreach ($map as $mkey => $mvalue) {
                if ($mkey == "Currency Code") {
                  if (strtolower($mvalue) == "us dollar") {
                    $data[$mkey] = "USD";
                  } else {
                    $data[$mkey] = trim(str_replace('&char(10)&', ' ', $csvRow[$key]));
                  }
                }

                if ($mkey == "Salutation") {
                  $data[$mkey] = $salu;
                } else if ($mkey == "First Name") {
                  if (!isset($data[$mkey]) || $data[$mkey] === null) {
                    $data[$mkey] = $first;
                  }
                  if (!isset($data["Salutation"]) || $data["Salutation"] === NULL) {
                    $data["Salutation"] = $salu;
                  }
                  if (!isset($data["Last Name"]) || $data["Last Name"] === NULL) {
                    $data["Last Name"] = $last;
                  }
                } else if ($mkey == "Last Name") {
                  $data[$mkey] = $last;
                  if (!isset($data["Salutation"]) || $data["Salutation"] === NULL) {
                    $data["Salutation"] = $salu;
                  }
                  if (!isset($data["First Name"]) || $data["First Name"] === NULL) {
                    $data["First Name"] = $first;
                  }
                }
                //return $data;
                if (strtolower($key) != strtolower($mvalue)) {
                  continue;
                }

                if ($mkey == "Contact Type") {
                  if (strtolower($mvalue) == "supplier") {
                    $data[$mkey] = "vendor";
                  } else {
                    $data[$mkey] = "customer";
                  }
                } else if ($mkey == "Work Phone" || $mkey == "Mobile" || $mkey == "Billing Phone" || $mkey == "Shipping Phone") {
                  $data[$mkey] = trim(str_replace(array('&char(10)&', '-'), array(' ', ' '), $csvRow[$key]));
                }else if($mkey == "Billing Zip Code" || $mkey == "Shipping Zip Code"){
                  //dd("Billing Zip Code");
                  $data[$mkey] = trim(str_replace(array('&char(10)&', '-'), array(' ', ' '), $csvRow["Postal code"]));
                } /*else if($mkey == "Billing State" || $mkey == "Shipping State"){
                  $validation = Validator::make(array($mkey=>$mvalue), [
                    $mkey => new StateValidation()
                    ]);
                  if($validation->fails()){
                    $data[$mkey] = "California";
                  }else{
                    $data[$mkey] = trim(str_replace(array('&char(10)&', '-'), array(' ', ''), $csvRow[$key]));
                  }
                }else if($mkey == "Billing Country" || $mkey == "Shipping Country"){
                  $validation = Validator::make(array($mkey=>$mvalue), [
                    $mkey => new CountryValidation()
                  ]);
                  if($validation->fails()){
                    $data[$mkey] = "United States";
                  }else{
                    $data[$mkey] = trim(str_replace(array('&char(10)&', '-'), array(' ', ''), $csvRow[$key]));
                  }
                }*/
                else if ($mvalue == $key) {
                  //echo "Initial state--->".$salu."---->".$first."---->".$last."\r\n";
                  //echo "mkey--->".$mvalue."---->".$key."--->".$mkey."\r\n";
                  if ($mkey == "First Name") {
                    continue;
                  } else {
                    //echo "process In--->".$mkey."\r\n\r\n\r\n";
                    $data[$mkey] = trim(str_replace('&char(10)&', ' ', $csvRow[$key]));
                  }
                }
              }
            }
          }else{
            //dd($map);
            foreach ($map as $mkey => $mvalue) {
              //echo $mkey."------->".$mvalue."<br />";
              $found = null;
              foreach ($csvRow as $key => $value) {
                if($mvalue != $key){
                  continue;
                }
                $found = 1;
                //echo $key."------->".$value."<br />";
                //echo $map[$key]."------->".$value."<br />";
                $data[$mkey] = trim(str_replace('&char(10)&', ' ', $value));
              }
              /*if($found == null){
                $data[$mkey] = $mvalue;
              }*/
            }
            //dd($data);
          }
        }
        else if($importType == "quickbookr"){
          $countryArray = array("usa", "u.s.a", "us", "united states", "unitedstates");
          //$csvRow = iconv('UTF-8', 'UTF-8//IGNORE', $csvRow);
          //dd($csvRow);
          foreach ($csvRow as $key => $value) {
            //$value = trim($value);
            //$value = mb_convert_encoding($value, "UTF-8", "auto");
            //echo $key;
            $salu = null;
            $first = null;
            $last = null;
            if(($key == "Customer" || $key == "Supplier") && is_string($csvRow[$key])){
              $temp_name = explode(' ', trim($csvRow[$key]));
              $solutations = ['Mr', 'Mrs', 'Ms', 'Miss', 'Dr', 'Prof'];
              if(in_array($temp_name[0], $solutations)){
                $salu = $temp_name[0];
              }

              if($salu == null){
                if($temp_name[0] != null){
                  $first = $temp_name[0];
                }
              }else{
                if(isset($temp_name[1])){
                  if($temp_name[1] != null){
                    $first = $temp_name[1];
                  }
                }
              }

              if($salu == null){
                for($i = 1; $i <= count($temp_name); $i++){
                  if(isset($temp_name[$i])) {
                    if($temp_name[$i] != null){
                      if($last == null){
                        $last = $temp_name[$i];
                      }else{
                        $last = $last." ".$temp_name[$i];
                      }
                    }
                  }
                }
              }else{
                for($i = 2; $i <= count($temp_name); $i++){
                  if(isset($temp_name[$i])) {
                    if($temp_name[$i] != null){
                      if($last == null){
                        $last = $temp_name[$i];
                      }else{
                        $last = $last." ".$temp_name[$i];
                      }
                    }
                  }
                }
              }
            }
            //return $salu."---->".$first."---->".$last;
            //$map = iconv('UTF-8', 'UTF-8//IGNORE', $map);
            foreach($map as $mkey => $mvalue){
              //echo $mkey;
              //$mvalue = trim($mvalue);
              //$mvalue = mb_convert_encoding($mvalue, "UTF-8", "auto");
              if($mkey == "Currency Code"){
                if(strtolower($mvalue) == "us dollar"){
                  $data[$mkey] = "USD";
                }else{
                  $data[$mkey] = trim(str_replace('&char(10)&', ' ', $csvRow[$key]));
                }
              }

              if($mkey == "Salutation"){
                $data[$mkey] = $salu;
              }else if($mkey == "First Name"){
                if(!isset($data[$mkey]) || $data[$mkey] === null){
                  $data[$mkey] = $first;
                }
                if(!isset($data["Salutation"]) || $data["Salutation"] === NULL){
                  $data["Salutation"] = $salu;
                }
                if(!isset($data["Last Name"]) || $data["Last Name"] === NULL){
                  $data["Last Name"] = $last;
                }
              }else if($mkey == "Last Name"){
                $data[$mkey] = $last;
                if(!isset($data["Salutation"]) || $data["Salutation"] === NULL){
                  $data["Salutation"] = $salu;
                }
                if(!isset($data["First Name"]) || $data["First Name"] === NULL){
                  $data["First Name"] = $first;
                }
              }
              //return $data;
              if($key != $mvalue && $key != "Address"){
                continue;
              }

              if($mkey == "Contact Type"){
                if(strtolower($mvalue) == "supplier"){
                  $data[$mkey] = "vendor";
                }else{
                  $data[$mkey] = "customer";
                }
              }else if($mkey == "Work Phone" || $mkey == "Mobile" || $mkey == "Billing Phone" || $mkey == "Shipping Phone" || $mkey == "Billing Fax" || $mkey == "Shipping Fax"){
                if(!is_string($csvRow[$key])){
                  continue;
                }
                if (strpos(strtolower($csvRow[$key]), "\r\n") !== false) {
                    print_r("New line exist \r\n");
                }

                $phoneNumbers = explode("\r\n", trim(str_replace(array('&char(10)&', '-'), array(' ', ' '), $csvRow[$key])));
                $phone = null;
                $fax = null;
                $mobile = null;
                foreach ($phoneNumbers as $pNumber){
                  if (strpos(strtolower($pNumber), 'phone:') !== false) {
                    $phone = trim(str_replace('phone:', '', strtolower($pNumber)));
                    if($phone !== null){
                      if (strpos(strtolower($pNumber), 'fax:') !== false) {
                        $newPhone = explode("fax:", $phone);
                        $phone = $newPhone[0];
                      }else{
                        $newPhone = explode("mobile:", $phone);
                        $phone = $newPhone[0];
                      }

                    }
                  }

                  if (strpos(strtolower($pNumber), 'mobile:') !== false) {
                    $mob = explode("Mobile:", $pNumber);
                    $mobile = trim(str_replace('mobile:', '', strtolower($mob[1])));
                  }

                  if (strpos(strtolower($pNumber), 'fax:') !== false) {
                    $faxNum = explode("Fax:", $pNumber);
                    if(strpos(strtolower($faxNum[1]), 'mobile:') !== false){
                      $faxNumNew = explode("Mobile:", $faxNum[1]);
                      $fax = trim(str_replace('fax:', '', strtolower($faxNumNew[0])));
                    }else{
                      $fax = trim(str_replace('fax:', '', strtolower($faxNum[1])));
                    }
                  }
                }

                if($phone !== null){
                  $data["Work Phone"] = $phone;
                  $data["Billing Phone"] = $phone;
                  $data["Shipping Phone"] = $phone;
                }

                if($mobile !== null){
                  $data["Mobile"] = $mobile;
                }

                if($fax !== null){
                  $data["Billing Fax"] = $fax;
                  $data["Shipping Fax"] = $fax;
                }
                //$data[$mkey] = trim(str_replace(array('&char(10)&', '-'), array(' ', ' '), $csvRow[$key]));
              }else if($mkey == "Billing Street"){
                //echo "---------------------->";
                //echo $key;
                if(!is_string($csvRow[$key])){
                  continue;
                }
                $billVar = explode(" ", $csvRow[$key]);
                $billIndexVar = null;
                $billStreet = null;
                $billState = null;
                $billZip = null;
                $billCountry = null;

                if(count($billVar) > 0){
                  $count = 0;
                  foreach($billVar as $billvar){
                    if((int) $billvar > 0){
                      $billIndexVar = $count;
                    }
                    $count++;
                  }
                }
                if($billIndexVar !== null && $billIndexVar > 0){
                  foreach($billVar as $bkey=>$bvar){
                    if($bkey < $billIndexVar-1){
                      if($billStreet === null){
                        $billStreet = $bvar;
                      }else{
                        $billStreet = $billStreet." ".$bvar;
                      }
                    }
                    if($bkey == $billIndexVar-1){
                      $billState = $bvar;
                    }

                    if($bkey == $billIndexVar){
                      $billZip = $bvar;
                    }
                    if($bkey > $billIndexVar){
                      if($billCountry === null){
                        $billCountry = $bvar;
                      }else{
                        $billCountry = $billCountry." ".$bvar;
                      }
                    }
                  }
                }
                $data["Billing Street"] = $billStreet;
                $data["Billing State"] = $billState;
                $data["Billing Zip Code"] = $billZip;
                if(in_array(strtolower($billCountry), $countryArray)){
                  $data["Billing Country"] = "United States";
                }else{
                  $data["Billing Country"] = $billCountry;
                }
              }else if($mkey == "Shipping Street"){
                if(!is_string($csvRow[$key])){
                  continue;
                }
                $shipVar = explode(" ", $csvRow[$key]);
                $shipIndexVar = null;
                $shipStreet = null;
                $shipState = null;
                $shipZip = null;
                $shipCountry = null;

                if(count($shipVar) > 0){
                  $shipcount = 0;
                  foreach($shipVar as $shipvar){
                    if((int) $shipvar > 0){
                      $shipIndexVar = $shipcount;
                    }
                    $shipcount++;
                  }
                }
                if($shipIndexVar !== null && $shipIndexVar > 0){
                  foreach($shipVar as $skey=>$svar){
                    if($skey < $shipIndexVar-1){
                      if($shipStreet === null){
                        $shipStreet = $svar;
                      }else{
                        $shipStreet = $shipStreet." ".$svar;
                      }
                    }
                    if($skey == $shipIndexVar-1){
                      $shipState = $svar;
                    }

                    if($skey == $shipIndexVar){
                      $shipZip = $svar;
                    }
                    if($skey > $shipIndexVar){
                      if($shipCountry === null){
                        $shipCountry = $svar;
                      }else{
                        $shipCountry = $shipCountry." ".$svar;
                      }
                    }
                  }
                }
                $data["Shipping Street"] = $shipStreet;
                $data["Shipping State"] = $shipState;
                $data["Shipping Zip Code"] = $shipZip;
                if(in_array(strtolower($shipCountry), $countryArray)){
                  $data["Shipping Country"] = "United States";
                }else{
                  $data["Shipping Country"] = $shipCountry;
                }
              }
              /* else if($mkey == "Billing State" || $mkey == "Shipping State"){
                $validation = Validator::make(array($mkey=>$mvalue), [
                  $mkey => new StateValidation()
                  ]);
                if($validation->fails()){
                  $data[$mkey] = "California";
                }else{
                  $data[$mkey] = trim(str_replace(array('&char(10)&', '-'), array(' ', ''), $csvRow[$key]));
                }
              }else if($mkey == "Billing Country" || $mkey == "Shipping Country"){
                $validation = Validator::make(array($mkey=>$mvalue), [
                  $mkey => new CountryValidation()
                ]);
                if($validation->fails()){
                  $data[$mkey] = "United States";
                }else{
                  $data[$mkey] = trim(str_replace(array('&char(10)&', '-'), array(' ', ''), $csvRow[$key]));
                }
              }*/
              else if($mvalue == $key){
                //echo "Initial state--->".$salu."---->".$first."---->".$last."\r\n";
                //echo "mkey--->".$mvalue."---->".$key."--->".$mkey."\r\n";
                if($mkey == "First Name" || $mkey == "Billing City" || $mkey == "Billing State" || $mkey == "Billing Zip Code" || $mkey == "Billing Country" || $mkey == "Shipping City" || $mkey == "Shipping State" || $mkey == "Shipping Zip Code" || $mkey == "Shipping Country"){
                  continue;
                }else{
                  //echo "process In--->".$mkey."\r\n\r\n\r\n";
                  if(is_string($csvRow[$key])){
                    $data[$mkey] = trim(str_replace('&char(10)&', ' ', $csvRow[$key]));
                  }
                }
              }
            }
          }
        }

        // this field is used in contact import
        if(isset($map["Instagram"])){
            $data["Instagram"] = $csvRow[$map["Instagram"]];
        }
        // these fields are used in item import
        if(isset($map["Description"])){
            $data["Description"] = $csvRow[$map["Description"]];
        }
        if(isset($map["MPN"])){
            $data["MPN"] = $csvRow[$map["MPN"]];
        }

        //dd($data);
        return $data;
    }
}
