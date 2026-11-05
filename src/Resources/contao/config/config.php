<?php

use Contao\ArrayUtil;
use Contao\System;
use Symfony\Component\HttpFoundation\Request;

use Jonnysp\Pannorama\Model\PannoramaModel;
use Jonnysp\Pannorama\Model\PannoramaHotspotModel;
use Jonnysp\Pannorama\Model\PannoramaSceneModel;
use Jonnysp\Pannorama\Widget\PannoramaScenePositionSelector;
use Jonnysp\Pannorama\Widget\PannoramaHotspotPositionSelector;
use Jonnysp\Pannorama\Widget\PannoramaTargetPositionSelector;

$GLOBALS['TL_MODELS']['tl_pannorama'] = PannoramaModel::class;
$GLOBALS['TL_MODELS']['tl_pannorama_scene'] = PannoramaSceneModel::class;
$GLOBALS['TL_MODELS']['tl_pannorama_hotspot'] = PannoramaHotspotModel::class;

$GLOBALS['BE_MOD']['pannorama']['pannorama' ] = array
(
	'tables' => array('tl_pannorama', 'tl_pannorama_scene', 'tl_pannorama_hotspot')
);

$GLOBALS['BE_FFL']['pannoramasceneposition']   = PannoramaScenePositionSelector::class;
$GLOBALS['BE_FFL']['pannoramahotspotposition'] = PannoramaHotspotPositionSelector::class;
$GLOBALS['BE_FFL']['pannoramatargetposition']  = PannoramaTargetPositionSelector::class;

$GLOBALS['TL_CSS'][] = 'bundles/jonnysppannorama/pannorama.css|static';
