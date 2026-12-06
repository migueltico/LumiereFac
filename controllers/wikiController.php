<?php

namespace controllers;

use config\view;
use config\helper as help;

class wikiController extends view
{
    public function index()
    {
        $icons = help::icon();
        view::renderT("main", array("wiki/body"), $icons);
    }
}
