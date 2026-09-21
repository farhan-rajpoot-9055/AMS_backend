<?php

/**
 * Returns Px or %
 *
 * @param string $freezeTablePixels
 *
 * @return array
 */
function PxToPercentage($freezeTablePixels)
{
    $action = config('constants.ACTION_COLUMN_WIDTH');
    $selection = config('constants.SELECTION_COLUMN_WIDTH');
    $freezeColumnActionWidth = ((float)$action*100) / (float)$freezeTablePixels."%";
    $freezeColumnSelectionWidth = ((float)$selection*100) / (float)$freezeTablePixels."%";
    return [
        'selection' => round((float)$freezeColumnSelectionWidth, 2),
        'action' => round((float)$freezeColumnActionWidth, 2),
        'selection_px' => $selection,
        'action_px' => $action
    ];

}