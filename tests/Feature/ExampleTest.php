<?php

it('serves the root landing page', function () {
    $this->get('/')->assertOk();
});
