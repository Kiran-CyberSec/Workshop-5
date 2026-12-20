<?php


function formatDuration($weeks) {
    return $weeks === 1 ? "1 week" : $weeks . " weeks";
}


function getCoursesByLevel($courses, $level) {
    return array_filter(
        $courses,
        fn($course) => $course["CourseLevel"] === $level
    );
}
 
function getCourseSummaries($courses) {
    return array_map(
        fn($course) => $course["CourseName"] . " (" .
            formatDuration((int) $course["courseDurations"]) . ")",
        $courses
    );
}


function getTotalWeeks($courses) {
    return array_reduce(
        $courses,
        fn($total, $course) => $total +
            (int) $course["courseDurations"],
        0
    );
}

?>