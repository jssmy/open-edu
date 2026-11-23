<?php

namespace App\Modules\Volunteering\Domain;

interface ConstancyPdfGenerator
{
    /**
     * @param array{
     *     code: string,
     *     teacher_name: string,
     *     course_name: string,
     *     starts_on: ?string,
     *     ends_on: ?string,
     *     issued_date: string,
     *     ong_name?: string
     * } $data
     */
    public function generateAndStore(array $data): string;
}
