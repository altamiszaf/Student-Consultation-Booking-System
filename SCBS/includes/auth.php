<?php
require_once __DIR__ . '/functions.php';

function require_student(): void {
    require_role('Student');
}

function require_lecturer(): void {
    require_role('Lecturer');
}
