<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Subject;
use Illuminate\Database\Seeder;

/**
 * Seeds the subjects from config/campusnotes.php and a handful of courses for each.
 * Safe to run more than once: existing subjects and courses are updated, never duplicated.
 */
class CourseCatalogSeeder extends Seeder
{
    /**
     * Courses per subject slug, as course code => course name.
     *
     * @var array<string, array<string, string>>
     */
    private const COURSES = [
        'computer-science' => [
            'CS 1101' => 'Introduction to Programming',
            'CS 2100' => 'Data Structures',
            'CS 3105' => 'Web Application Development',
        ],
        'mathematics' => [
            'MATH 1210' => 'Calculus II',
            'MATH 2240' => 'Linear Algebra',
        ],
        'biology' => [
            'BIO 1401' => 'Cell Biology',
            'BIO 2210' => 'Genetics',
        ],
        'economics' => [
            'ECON 2010' => 'Microeconomics',
            'ECON 2020' => 'Macroeconomics',
        ],
        'psychology' => [
            'PSY 1100' => 'Intro to Psychology',
            'PSY 2300' => 'Developmental Psychology',
        ],
        'chemistry' => [
            'CHEM 1100' => 'General Chemistry',
            'CHEM 2300' => 'Organic Chemistry',
        ],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (config('campusnotes.subjects') as $slug => $name) {
            $subject = Subject::updateOrCreate(['slug' => $slug], ['name' => $name]);

            foreach (self::COURSES[$slug] ?? [] as $code => $courseName) {
                Course::updateOrCreate(
                    ['code' => $code],
                    ['subject_id' => $subject->id, 'name' => $courseName],
                );
            }
        }
    }
}
