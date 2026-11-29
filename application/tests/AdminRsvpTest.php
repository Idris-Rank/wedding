<?php

namespace Application\Tests;

defined('DS') or exit('No direct access.');

class AdminRsvpTest extends \PHPUnit\Framework\TestCase
{
    /**
     * RSVP management must preserve the current admin UI contract.
     *
     * @group application
     */
    public function testRsvpViewHasConsistentStateAndDeleteAction()
    {
        $view = file_get_contents(path('package').'admin'.DS.'views'.DS.'partials'.DS.'rsvps.blade.php');

        $this->assertStringContainsString('rounded-lg', $view);
        $this->assertStringContainsString('@if (count($rsvps))', $view);
        $this->assertStringContainsString('Belum ada RSVP', $view);
        $this->assertStringContainsString("confirm('Hapus RSVP ini?')", $view);
    }
}
