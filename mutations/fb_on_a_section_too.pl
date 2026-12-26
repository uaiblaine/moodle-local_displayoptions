# The page of one section counts as the main page of a course.
s/ && !str_starts_with\(\$type, 'course-view-section-'\)//;
