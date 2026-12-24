<?php

namespace App\Enums;

/** The order here is the order of tasks in a mixed round. */
enum TaskType: string
{
    case Translate = 'translate';
    case Build = 'build';
    case Question = 'question';
    case Gap = 'gap';
    case Article = 'article';
}
