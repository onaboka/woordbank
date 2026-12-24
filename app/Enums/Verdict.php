<?php

namespace App\Enums;

enum Verdict: string
{
    case Correct = 'correct';
    case Almost = 'almost';
    case Wrong = 'wrong';
}
