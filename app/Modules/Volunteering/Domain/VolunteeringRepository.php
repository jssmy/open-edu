<?php

namespace App\Modules\Volunteering\Domain;

interface VolunteeringRepository
{
    /**
     * @return list<SurveyQuestion>
     */
    public function listQuestions(bool $onlyActive = false): array;

    public function findQuestion(int $id): ?SurveyQuestion;

    public function saveQuestion(SurveyQuestion $question): SurveyQuestion;

    /**
     * @param  list<int>  $orderedIds
     */
    public function reorderQuestions(array $orderedIds): void;

    public function deleteQuestion(int $id): void;

    /**
     * @return list<array{
     *     offering_id: int,
     *     course_id: int,
     *     course_name: string,
     *     group_code: string,
     *     starts_on: ?string,
     *     ends_on: ?string,
     *     effective_status: string,
     *     latest_request: ?array{
     *         id: int,
     *         status: string,
     *         rejection_reason: ?string,
     *         submitted_at: string,
     *         reviewed_at: ?string,
     *         constancy: ?array{
     *             id: int,
     *             code: string,
     *             issued_at: string,
     *             download_url: string
     *         }
     *     }
     * }>
     */
    public function listTeacherFinishedOfferings(int $teacherId): array;

    /**
     * @return array{
     *     offering_id: int,
     *     course_id: int,
     *     course_name: string,
     *     group_code: string,
     *     starts_on: ?string,
     *     ends_on: ?string,
     *     is_assigned_teacher: bool,
     *     is_finished: bool,
     *     has_active_or_approved_request: bool
     * }|null
     */
    public function getOfferingContextForTeacher(int $courseOfferingId, int $teacherId): ?array;

    /**
     * @param  list<array{
     *     survey_question_id: int,
     *     question_prompt: string,
     *     question_type: QuestionType,
     *     question_options: ?list<string>,
     *     question_is_required: bool,
     *     answer_value: string|int|list<string>
     * }>  $answerSnapshots
     */
    public function submitSurveyAndCreateRequest(
        int $teacherId,
        int $courseOfferingId,
        array $answerSnapshots,
    ): VolunteerConstancyRequest;

    /**
     * @return array{
     *     data: list<array{
     *         id: int,
     *         status: string,
     *         teacher_id: int,
     *         teacher_name: string,
     *         teacher_email: string,
     *         course_offering_id: int,
     *         course_name: string,
     *         group_code: string,
     *         starts_on: ?string,
     *         ends_on: ?string,
     *         submitted_at: string,
     *         reviewed_at: ?string,
     *         constancy_id: ?int,
     *         constancy_code: ?string
     *     }>,
     *     meta: array{current_page: int, last_page: int, per_page: int, total: int, from: ?int, to: ?int}
     * }
     */
    public function paginateConstancyRequests(?string $search, ?string $status, int $page = 1, int $perPage = 15): array;

    /**
     * @return array{
     *     id: int,
     *     status: string,
     *     rejection_reason: ?string,
     *     submitted_at: string,
     *     reviewed_at: ?string,
     *     reviewer_name: ?string,
     *     teacher: array{id: int, name: string, email: string},
     *     offering: array{id: int, course_name: string, group_code: string, starts_on: ?string, ends_on: ?string},
     *     constancy: ?array{id: int, code: string, file_url: string, issued_at: string}
     * }|null
     */
    public function findConstancyRequestDetail(int $requestId): ?array;

    /**
     * @return array{
     *     data: list<array{
     *         survey_version: string,
     *         submitted_at: string,
     *         answers: list<array{
     *             id: int,
     *             question_prompt: string,
     *             question_type: string,
     *             answer_value: string|int|list<string>
     *         }>
     *     }>,
     *     meta: array{current_page: int, last_page: int, per_page: int, total: int, from: ?int, to: ?int}
     * }
     */
    public function paginateAnonymousSurveyResponses(int $page = 1, int $perPage = 15): array;

    public function bumpSurveyVersion(): string;

    public function currentSurveyVersion(): string;

    /**
     * @return list<array{
     *     submission_code: string,
     *     survey_version: string,
     *     submitted_at: string,
     *     question_prompt: string,
     *     answer_text: string
     * }>
     */
    public function exportAnonymousSurveyResponses(): array;

    public function approveConstancyRequest(int $requestId, int $reviewerId, ConstancyPdfGenerator $pdfGenerator): VolunteerConstancy;

    public function rejectConstancyRequest(int $requestId, int $reviewerId, string $reason): VolunteerConstancyRequest;

    public function findConstancy(int $constancyId): ?VolunteerConstancy;
}
