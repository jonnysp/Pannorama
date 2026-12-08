<?php
namespace Jonnysp\Pannorama\Widget;

use Contao\Widget;
use Contao\System;
use Contao\StringUtil;
use Contao\FilesModel;
use Contao\File;
use Contao\Image\ResizeConfiguration;
use Contao\Image\ResizeOptions;
use Contao\Image\ImportantPart;

use Jonnysp\Pannorama\Model\PannoramaSceneModel;
use Jonnysp\Pannorama\Model\PannoramaHotspotModel;

class PannoramaTargetPositionSelector extends Widget
{
    protected $strTemplate = 'be_widget';
    protected $blnSubmitInput = true;    
 
    public function generate(): string
    {
        $this->loadLanguageFile('tl_pannorama');
        
//        $GLOBALS['TL_JAVASCRIPT'][] = 'bundles/jonnysppannorama/pannellum.js';
//        $GLOBALS['TL_CSS'][] = 'bundles/jonnysppannorama/pannellum.css';
//        $GLOBALS['TL_CSS'][] = 'bundles/jonnysppannorama/hotspots.css';

        $container = System::getContainer();
        $rootDir = $container->getParameter('kernel.project_dir');

        $selfspot = PannoramaHotspotModel::findByPk($this->__get('currentRecord'));
        $startscene = $selfspot ? PannoramaSceneModel::findByPk($selfspot->sceneId) : null;
        $config = [];

        if ($startscene) {
            // Config je nach Typ
            switch ($startscene->type) {
                case 'equirectangular':
                    $config['type'] = 'equirectangular';
                    $fileModel = FilesModel::findByPk($startscene->panorama);
                    if ($fileModel) {
                        $config['panorama'] = $fileModel->path;
                    }
                    break;

                case 'cubemap_single':
                    $config['type'] = 'cubemap';
                    $filemodel = FilesModel::findByPk($startscene->panorama);
                    if (isset($filemodel)) {
                        $file = new File($filemodel->path);
                        if ($file->isImage && $file->isGdImage) {
                            $panelsizeheight = $file->imageSize[1] / 3;
                            $panelsizewidth = $file->imageSize[0] / 4;
                            if ($panelsizeheight == $panelsizewidth) {
                                $cubemap = [];

                                $resizeconfig = (new ResizeConfiguration())
                                                ->setWidth($panelsizewidth)
                                                ->setHeight($panelsizeheight)
                                                ->setMode(ResizeConfiguration::MODE_CROP)
                                                ->setZoomLevel(100);

                                $image = System::getContainer()
                                        ->get('contao.image.factory')
                                        ->create($rootDir . '/' . $filemodel->cloneOriginal()->path);

                                // Front
                                $image->setImportantPart(new ImportantPart(0.25, 0.333333333333333, 0.25, 0.333333333333333));
                                $cubemap[] = System::getContainer()->get('contao.image.resizer')->resize($image, $resizeconfig, new ResizeOptions())->getUrl($rootDir);

                                // Right
                                $image->setImportantPart(new ImportantPart(0.5, 0.333333333333333, 0.25, 0.333333333333333));
                                $cubemap[] = System::getContainer()->get('contao.image.resizer')->resize($image, $resizeconfig, new ResizeOptions())->getUrl($rootDir);

                                // Back
                                $image->setImportantPart(new ImportantPart(0.75, 0.333333333333333, 0.25, 0.333333333333333));
                                $cubemap[] = System::getContainer()->get('contao.image.resizer')->resize($image, $resizeconfig, new ResizeOptions())->getUrl($rootDir);

                                // Left
                                $image->setImportantPart(new ImportantPart(0, 0.333333333333333, 0.25, 0.333333333333333));
                                $cubemap[] = System::getContainer()->get('contao.image.resizer')->resize($image, $resizeconfig, new ResizeOptions())->getUrl($rootDir);

                                // Top
                                $image->setImportantPart(new ImportantPart(0.25, 0, 0.25, 0.333333333333333));
                                $cubemap[] = System::getContainer()->get('contao.image.resizer')->resize($image, $resizeconfig, new ResizeOptions())->getUrl($rootDir);

                                // Bottom
                                $image->setImportantPart(new ImportantPart(0.25, 0.666666666666666, 0.25, 0.333333333333333));
                                $cubemap[] = System::getContainer()->get('contao.image.resizer')->resize($image, $resizeconfig, new ResizeOptions())->getUrl($rootDir);

                                $config['cubeMap'] = $cubemap;
                                unset($cubemap);
                            } else {
                                echo $GLOBALS['TL_LANG']['tl_pannorama']['notcubemap'];
                            }
                        }
                    }
                    break;

                case 'cubemap_multi':
                    $config['type'] = 'cubemap';
                    if (
                        $startscene->panoramafront !== null && 
                        $startscene->panoramaright !== null && 
                        $startscene->panoramaback !== null &&
                        $startscene->panoramaleft !== null && 
                        $startscene->panoramaup !== null && 
                        $startscene->panoramadown !== null
                    ) {
                        $config['cubeMap'] = [
                            FilesModel::findByPk($startscene->panoramafront)->path,
                            FilesModel::findByPk($startscene->panoramaright)->path,
                            FilesModel::findByPk($startscene->panoramaback)->path,
                            FilesModel::findByPk($startscene->panoramaleft)->path,
                            FilesModel::findByPk($startscene->panoramaup)->path,
                            FilesModel::findByPk($startscene->panoramadown)->path
                        ];
                    }
                    break;
            }

            $config['autoLoad'] = true;
            $config['pitch'] = isset($this->varValue[0]) ? floatval($this->varValue[0]) : 0;
            $config['yaw'] = isset($this->varValue[1]) ? floatval($this->varValue[1]) : 0;
            $config['hfov'] = isset($this->varValue[2]) ? intval($this->varValue[2]) : 75;
            $config['hotSpotDebug'] = true;
            $config['compass'] = (bool) $startscene->compass;
            $config['northOffset'] = (int) $startscene->northOffset;
            $config['doubleClickZoom'] = (bool) $startscene->doubleClickZoom;
            
            if ((bool) $startscene->useminmaxhfov === true) {
                $config['minHfov'] = (int) $startscene->minHfov;
                $config['maxHfov'] = (int) $startscene->maxHfov;
            }

            if ((bool) $startscene->useminmaxyaw === true) {
                $config['minYaw'] = (int) $startscene->minYaw;
                $config['maxYaw'] = (int) $startscene->maxYaw;
            }

            if ((bool) $startscene->useminmaxpitch === true) {
                $config['minPitch'] = (int) $startscene->minPitch;
                $config['maxPitch'] = (int) $startscene->maxPitch;
            }

            if ((bool) $startscene->showZoomCtrl === true || (bool) $startscene->showFullscreenCtrl === true) {
                $config['showControls'] = true;
                $config['showZoomCtrl'] = (bool) $startscene->showZoomCtrl;
                $config['showFullscreenCtrl'] = (bool) $startscene->showFullscreenCtrl;
            } else {
                $config['showControls'] = false;
            }

            if ((bool) $startscene->showTitle === true) {
                if ($startscene->title != '') {
                    $config['title'] = $startscene->title;
                }
                if ($startscene->author != '') {
                    $config['author'] = $startscene->author;
                }
            }
            
            if (isset($startscene->id) && !empty($startscene->id)) {
                if (PannoramaHotspotModel::countBy('pid', $startscene->id) > 0) {
                    foreach (PannoramaHotspotModel::findByPid($startscene->id) as $hotkey => $hotvalue) {
                        if ($selfspot !== $hotvalue) {
                            $tempposition = unserialize((string) $hotvalue->position, ['allowed_classes' => false]);
                            $hotspot = [];
                            $hotspot['pitch'] = isset($tempposition[0]) ? floatval($tempposition[0]) : 0; 
                            $hotspot['yaw'] = isset($tempposition[1]) ? floatval($tempposition[1]) : 0;
                            $hotspot['type'] = 'info';
                            $hotspot['text'] = $hotvalue->title;
                            $hotspot['cssClass'] = $hotvalue->type . '_spot';
                            $config['hotSpots'][] = $hotspot;
                        }
                    }
                }
            }

            $pannoramaName = 'pannoramatarget' . $this->__get('currentRecord') . '_' . $this->strId;
            $canvasId = $pannoramaName . '_canvas';
        
            echo '<div class="tl_text" id="' . $canvasId . '" style="width:auto; height:300px;"></div><br>
                <script type="text/javascript">
                (function() {
                    var viewerName = "' . $pannoramaName . '";
                    var canvasId = "' . $canvasId . '";
                    var fieldId = "' . $this->strId . '";
                    var viewerInstance = null;

                    function updateValues() {
                        if (!viewerInstance) return;
                        var pitchInput = document.getElementById("ctrl_" + fieldId + "_0");
                        var yawInput = document.getElementById("ctrl_" + fieldId + "_1");
                        var hfovInput = document.getElementById("ctrl_" + fieldId + "_2");

                        if (pitchInput) pitchInput.value = viewerInstance.getPitch();
                        if (yawInput) yawInput.value = viewerInstance.getYaw();
                        if (hfovInput) hfovInput.value = viewerInstance.getHfov();
                    }

                    function initViewer() {
                        var container = document.getElementById(canvasId);
                        if (!container || viewerInstance) {
                            return;
                        }

                        // Warten, bis das Element im DOM sichtbar ist (Subpaletten-Schutz)
                        if (container.offsetWidth === 0 || container.offsetHeight === 0) {
                            setTimeout(initViewer, 150);
                            return;
                        }

                        viewerInstance = pannellum.viewer(canvasId, ' . json_encode($config) . ');

                        viewerInstance.on("mouseup", updateValues);
                        viewerInstance.on("mousedown", updateValues);
                        viewerInstance.on("zoomchange", updateValues);
                    }

                    if (document.readyState === "complete" || document.readyState === "interactive") {
                        initViewer();
                    } else {
                        window.addEventListener("DOMContentLoaded", initViewer);
                    }

                    setTimeout(initViewer, 150);
                    setTimeout(initViewer, 500);
                })();
                </script>';

            unset($config);

            $arrFields = [];

            if (!is_array($this->varValue)) {
                $this->varValue = array_values(StringUtil::deserialize($this->varValue, true));
            }

            for ($i = 0; $i < 3; $i++) {
                $arrFields[] = sprintf(
                    '<input type="text" name="%s[]" id="ctrl_%s" class="tl_text_3" value="%s" %s onfocus="Backend.getScrollOffset()">',
                    $this->strName,
                    $this->strId . '_' . $i,
                    StringUtil::specialchars((string) ($this->varValue[$i] ?? '')),
                    $this->getAttributes()
                );
            }

            return sprintf('<div id="ctrl_%s"%s>%s</div>%s',
                            $this->strId,
                            ($this->strClass !== '' ? ' class="' . $this->strClass . '"' : ''),
                            implode(' ', $arrFields),
                            $this->wizard);
        }

        return '';    
    }
}