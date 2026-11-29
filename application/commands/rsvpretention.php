<?php

defined('DS') or exit('No direct access.');

class Rsvpretention_Command extends Command
{
    public function run(array $arguments = [])
    {
        $cutoff = date('Y-m-d', strtotime('-180 days'));
        $weddings = DB::table('weddings')->get();
        $deleted = 0;

        foreach ($weddings as $wedding) {
            $last_event = DB::table('wedding_events')
                ->where('wedding_id', '=', $wedding->id)
                ->order_by('event_date', 'desc')
                ->first();

            if ($last_event && $last_event->event_date < $cutoff) {
                $deleted += DB::table('wedding_rsvps')
                    ->where('wedding_id', '=', $wedding->id)
                    ->delete();
            }
        }

        echo $this->info('RSVP yang dihapus: '.$deleted);
    }
}
