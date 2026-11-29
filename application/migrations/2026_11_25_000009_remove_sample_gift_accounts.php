<?php

defined('DS') or exit('No direct access.');

class Remove_Sample_Gift_Accounts
{
    public function up()
    {
        DB::table('wedding_gifts')->where('account_number', '=', '1234567890')->delete();
        DB::table('wedding_gifts')->where('account_number', '=', '081234567890')->delete();
    }

    public function down()
    {
        // Sample account details must not be restored by rollback.
    }
}
