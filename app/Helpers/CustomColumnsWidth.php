<?php

/**
 * @param integer $totalLockedColumns
 * @param string $freezeTablePixels
 * @param array $width_array
 * @param array $lockedColumns
 * @return array
 */
function customColumnsWidth($totalLockedColumns, $width_array, $lockedColumns, $freezeTablePixels)
{
    $globalWidth = 0;
    $i=0;
    $remainingLockColumns=[];
    $percentage = PxToPercentage($freezeTablePixels);
    $action = $percentage['action'];
    $selection = $percentage['selection'];
    $actionSelection = (float)$action + (float)$selection;
    $remWidth = 100 - $actionSelection;
    $defaultColumnWidth = config('constants.DEFAULT_COLUMN_WIDTH') - $actionSelection;
    // Name array for modules listing if add any column name in array it set that column width according to code below
    $nameArray = config('constants.DEFAULT_COLUMNS_ARRAY');
    // Date array for modules listing if add any column name in array it set that column width according to code below
    $dateArray = ['date'];
    // default Columns array
    $defaultArray = array_merge($nameArray, $dateArray);
    foreach ($lockedColumns as $lock) {
        if (!in_array($lock['slug'], $defaultArray)) {
            $remainingLockColumns[] = $lock;
        }
    }
    $totalRemainingLocked = count($remainingLockColumns);
    foreach ($lockedColumns as $key=>$locked) {
        switch ($totalLockedColumns) {
            case 1:
                $lockedColumns[$key]['width'] = $remWidth;
                $width_array[] = $remWidth ."%";
                break;
            case 2:
                if (in_array($locked['slug'], $nameArray)) {
                    if($i == 0)
                    {
                        $locked['width'] = ($remWidth * 60) / 100 ."%";
                        $lockedColumns[$key]['width'] = $locked['width'] ;
                        $width_array[] =$lockedColumns[$key]['width'];
                        $i++;
                    }else{
                        $locked['width'] = ($remWidth * 40) / 100 ."%";
                        $lockedColumns[$key]['width'] = $locked['width'] ;
                        $width_array[] = $lockedColumns[$key]['width'];
                    }
                }else{
                    $width_array[0] = ($remWidth * 60) / 100 ."%";
                    $width_array[1] = ($remWidth * 40) / 100 ."%";

                }
                break;
            case 3:
                if (in_array($locked['slug'], $nameArray)) {
                    if($i == 0 ){
                        $locked['width'] = ($remWidth * 50) / 100 ."%";
                        $lockedColumns[$key]['width'] = $locked['width'] ;
                        $width_array[] =$lockedColumns[$key]['width'];
                        $i++;
                    }else{
                        $locked['width'] = ($remWidth * 25) / 100 ."%";
                        $lockedColumns[$key]['width'] = $locked['width'] ;
                        $width_array[] = $lockedColumns[$key]['width'];
                    }
                }else{
                    $width_array[0] = ($remWidth * 50) / 100 ."%";
                    $width_array[1] = ($remWidth * 25) / 100 ."%";
                    $width_array[2] = ($remWidth * 25) / 100 ."%";

                }
                break;
            case (4 || $totalLockedColumns > 4):
                    if (in_array($locked['slug'], $nameArray)) {
                        $locked['width'] = ($remWidth * 40) / 100 ."%";
                        $width_array[] = $locked['width'];
                        $globalWidth = $globalWidth + (float) $locked['width'];
                        $i++;
                    }
                    elseif (in_array($locked['slug'], $dateArray)) {
                        $locked['width'] = ($remWidth * 20) / 100 ."%";;
                        $width_array[] = $locked['width'];
                        $globalWidth = $globalWidth +  (float)$locked['width'];

                    }
                    else {
                            if($globalWidth > 0){
                                $remainingWidth = $remWidth - (float)$globalWidth;
                                $eachColumnWidth = $remainingWidth / $totalRemainingLocked;
                                $width_array[] = $eachColumnWidth . "%";
                            }else{
                                $width_array[0] = ($remWidth * 40) / 100 ."%";
                                $globalWidthForRemainingColumns = $width_array[0];
                                $remainWidth = $remWidth - (float)$globalWidthForRemainingColumns;
                                $totalLockedColumnsRemain = $totalLockedColumns - 1;
                                $eachColumnWidth = $remainWidth / $totalLockedColumnsRemain;
                                for ($j=1;$j<$totalLockedColumns;$j++){
                                    $width_array[$j] = $eachColumnWidth ."%";
                                }
                            }
                    }
                break;
        }
    }
    $width_array[] = $lockedColumns;
    return $width_array;
}
