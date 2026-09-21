<?php

namespace App\Traits;

trait CSVTraits
{
    /**
     * Convert array to CSV
     *
     * @param array $data
     * @return string
     */
    function arrayToCSV($data)
    {
        ini_set('auto_detect_line_endings',TRUE);
        $header = [];
        $liner = [];

        // Make header
        foreach ($data as $dxd) {
            foreach ($dxd as $prop => $d) {
                if (!in_array($prop, $header)) $header[] = $prop;
            }
        }

//        dd(count($data));
        // Add lines
        foreach ($data as $x) {
            $line = '';
            $first = true;
            foreach ($data as $key => $val) {
                foreach ($header as $head) {
                    if (isset($val[$head])) {
                        $line .= ($first === true ? '' : ', ') . str_replace(array(',', '#', '-'), array(' '),$val[$head]);
                    } else {
                        if ($first !== true) $line .= ', ';
                    }
                    if ($first === true) $first = false;
                }
                $line .= "\n";
                $first = true;
            }
            //var_dump('---------------------------------------->');
        }
        //var_dump($line);
        return implode(',', $header) . "\n" . $line;
        //return implode(',', $header) . "\n";
    }

    /**
     * Convert CSV to array
     *
     * @param string $csv
     * @return array
     */
    function csvToArray($csv, $importType = "seebiz")
    {
        ini_set('auto_detect_line_endings',TRUE);
        //$arrayData = array_map('str_getcsv', file($csv->getRealPath()));
        $csvData = mb_convert_encoding(file_get_contents($csv->getRealPath()), 'HTML-ENTITIES', "UTF-8");
        //dd($csvData);
        //$lines = explode(PHP_EOL, $csvData);
        $dataLines = "";
        if($importType == "zoho"){
            $dataLines = str_replace(array("\r\n", "\n"), array("@@@@@"), $csvData);
        }else if($importType == "seebiz"){
            $dataLines = str_replace(array("\r\n"), array("@@@@@"), $csvData);
        }else{
            $dataLines = str_replace(array(",\r\n", '"'."\r\n", "\r\n"), array(",@@@@@", '"@@@@@', "@@@@@"), $csvData);
            //$dataLines = str_replace(array("\r\n"), array("@@@@@"), $csvData);
        }
        $lines = explode("@@@@@", $dataLines);
        //dd($lines);
        $newLinesAdded = null;
        foreach($lines as $key => $value){
            if($value == ""){
                continue;
            }
            if($key == 0){
                $newLines = explode("\r\n", $value);
                if(count($newLines) > 1){
                    $newLinesAdded = "added";
                    foreach ($newLines as $nkey => $new){
                        $lines[$nkey] = str_replace("\n", " ", $new);
                    }
                }else{
                    $lines[$key] = str_replace("\n", " ", $value);
                }
            }
            if($key != 0){
                if($newLinesAdded == "added"){
                    $lines[$key+1] = str_replace("\n", " ", $value);
                }else{
                    $lines[$key] = str_replace("\n", " ", $value);
                }
            }
        }
        $arrayData = array();
        foreach ($lines as $line) {
            if($line != NULL) {
                $abc = str_getcsv($line);
                $lineEmpty = true;
                foreach($abc as $keyabc=>$valueabc){
                    if(!empty($valueabc)){
                        $lineEmpty = false;
                    }
                }
                if($abc != NULL && $lineEmpty === false) {
                    $arrayData[] = $abc;
                }
            }
        }
        //dd($arrayData);
        //exit();
        $csvHeaders = $arrayData[0];
        array_shift($arrayData);
        $csvContent = [];
        $ncount = 0;
        $wrongRecords = [];
        $totalWrongs = 0;
        foreach ($arrayData as $node) {
            $temp = [];
            if(count($node) > count($csvHeaders)){
                //var_dump($node);
                //var_dump($ncount);
                $wrongRecords[] = array('csvIndex'=>$ncount, 'csvValue'=>$node);
                $totalWrongs++;
                $ncount++;
                continue;
            }
            foreach ($node as $nodekey => $value) {
                $temp[trim($csvHeaders[$nodekey])] = trim(str_replace(array("#", '"', "\n", "\\"), array("No.", ' ',' ', ' '), $value));
                //$temp[trim($csvHeaders[$key])] = trim(str_replace(array('#', '\r\n', '\r', '\n', '\t', '\\', '""', "&nbsp;"), array("No.", ' ', ' ', ' ', ' ', ' ', '"', ' '), $value));
            }
            $csvContent[] = $temp;
            $ncount++;
        }
        $csvContent['totalWrongs'] = $totalWrongs;
        $csvContent['wrongRecords'] = $wrongRecords;
        //var_dump("In CSV Trait");
        //dd($csvContent);
        //exit();
        return $csvContent;
    }

    /**
     * Get CSV header row
     *
     * @param string $csv
     * @return mixed
     */
    function csvHeader($csv)
    {
        list($type, $csv) = explode(';', $csv);
        list(, $csv) = explode(',', $csv);
        list(, $type) = explode('/', $type);
        $data = base64_decode($csv);
        $data = array_map('str_getcsv', preg_split('/\r*\n+|\r+/', $data));
        // Map data
        $csvHeaders = $data[0];

        return $csvHeaders;
    }

    /**
     * Get CSV header row
     *
     * @param $csv
     * @return array
     */
    function csvHeaderRow($csv)
    {
        return array_map('str_getcsv', file($csv->getRealPath()))[0];
    }
}