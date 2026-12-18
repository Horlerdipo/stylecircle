<?php

test('unknown api routes return the shared error envelope', function () {
    $this->getJson('/api/v1/does-not-exist')
        ->assertNotFound()
        ->assertJsonPath('error.code', 'NOT_FOUND')
        ->assertJsonStructure(['error' => ['code', 'message']]);
});
