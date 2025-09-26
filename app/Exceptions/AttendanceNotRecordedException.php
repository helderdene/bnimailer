<?php

namespace App\Exceptions;

use Exception;

class AttendanceNotRecordedException extends Exception
{
    /**
     * Create a new exception instance.
     */
    public function __construct(string $message = 'Attendance has not been recorded for this event')
    {
        parent::__construct($message);
    }
}