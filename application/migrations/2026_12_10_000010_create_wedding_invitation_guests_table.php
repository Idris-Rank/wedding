<?php

defined('DS') or exit('No direct access.');

class Create_Wedding_Invitation_Guests_Table
{
    public function up()
    {
        Schema::create('wedding_invitation_guests', function ($table) {
            $table->charset('utf8mb4');
            $table->collate('utf8mb4_bin');
            $table->increments('id');
            $table->integer('wedding_id');
            $table->string('name', 150);
            $table->string('phone', 15);
            $table->boolean('is_sent')->defaults(false);
            $table->unique(['wedding_id', 'name', 'phone'], 'wedding_invitation_guests_identity');
            $table->index(['wedding_id', 'is_sent', 'id'], 'wedding_invitation_guests_status');
            $table->foreign('wedding_id')->references('id')->on('weddings')->on_delete('cascade')->on_update('cascade');
        });
    }

    public function down()
    {
        Schema::drop_if_exists('wedding_invitation_guests');
    }
}
