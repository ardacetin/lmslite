<?php

it('does nothing unless LMS_AUTO_DEPLOY is enabled in .env', function () {
    $this->artisan('lms:post-deploy')
        ->expectsOutputToContain('skipped')
        ->assertSuccessful();
});
