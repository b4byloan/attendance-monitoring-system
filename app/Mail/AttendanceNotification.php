<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AttendanceNotification extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $studentName,
        public string $gradeSection,
        public string $date,
        public string $time,
        public string $status
    ) {}

    public function build(): static
    {
        $isTimeIn = $this->status === 'TIME IN';

        return $this->subject(
            $isTimeIn
                ? 'ECNHS - Student Arrival Notification'
                : 'ECNHS - Student Departure Notification'
        )->view(
            $isTimeIn
                ? 'emails.attendance-time-in'
                : 'emails.attendance-time-out'
        );
    }
}
