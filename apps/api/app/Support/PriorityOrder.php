<?php

namespace App\Support;

/**
 * Priorities are stored as words, so a plain ORDER BY sorts them alphabetically
 * (medium above high). This expression ranks them by meaning: urgent first.
 */
class PriorityOrder
{
    public const SQL = "CASE priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END";
}
