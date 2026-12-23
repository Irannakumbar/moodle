<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * English language strings for block_cynaris_stats.
 *
 * @package    block_cynaris_stats
 * @copyright  2026 Iranna Kumbar (Cynaris Solutions Internship)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Cynaris Learning Stats';
$string['plugindescription'] = 'Displays permission-scoped course, enrolment, completion, and recent activity statistics.';

$string['cynaris_stats:addinstance'] = 'Add a new Cynaris Learning Stats block';
$string['cynaris_stats:myaddinstance'] = 'Add a new Cynaris Learning Stats block to Dashboard';
$string['cynaris_stats:viewglobalstats'] = 'View site-wide learning statistics';

$string['statsheading'] = 'Learning Overview';
$string['scope_global'] = 'Site-wide scope';
$string['scope_course'] = 'Course scope: {$a}';
$string['scope_personal'] = 'Your learning scope';

$string['totalcourses'] = 'Total Courses';
$string['mycourses'] = 'Enrolled Courses';
$string['enrolledparticipants'] = 'Enrolled Participants';
$string['registeredusers'] = 'Registered Users';
$string['totalusers'] = 'Total Users';
$string['completedcourses'] = 'Completed Courses';
$string['coursecompletion'] = 'Course Completion';
$string['coursecompletions'] = 'Course Completions';

$string['recentactivity'] = 'Recent Activity (Last 7 Days)';
$string['recentactivitycount'] = '{$a} events recorded in the last 7 days';
$string['recentlogins'] = '{$a} site logins in the last 7 days';
$string['norecentactivity'] = 'No recent activity recorded in the last 7 days.';
$string['nostatistics'] = 'No statistics available for the current context.';
$string['activitylogunavailable'] = 'Activity log store is currently unavailable.';

$string['unavailable'] = 'Unavailable';
$string['restrictedstat'] = 'Restricted to authorized roles';
$string['completiondisabled'] = 'Completion tracking disabled';
$string['nopermission'] = 'You do not have permission to view these statistics.';
$string['loginrequired'] = 'Sign in to view your learning statistics.';

$string['progressdashboard'] = 'Student Progress Dashboard';
$string['viewprogressdashboard'] = 'Open Progress Dashboard';
$string['openaitutor'] = 'Open AI Tutor';
$string['airecommendations'] = 'AI Study Recommendations';
$string['studentname'] = 'Student';
$string['enrolledcourses'] = 'Enrolled Courses';
$string['gradedactivities'] = 'Graded Activities';
$string['averagegrade'] = 'Average Grade';
$string['highestgrade'] = 'Highest Grade';
$string['lowestgrade'] = 'Lowest Grade';
$string['completionprogress'] = 'Completion Progress';

$string['chart_course_performance'] = 'Performance by Course';
$string['chart_grade_distribution'] = 'Grade Distribution';
$string['chart_progress_over_time'] = 'Progress Over Time';
$string['chart_assignment_performance'] = 'Assignment Performance';

$string['dist_excellent'] = 'Excellent (85%+)';
$string['dist_good'] = 'Good (70-84%)';
$string['dist_average'] = 'Average (50-69%)';
$string['dist_needs_improvement'] = 'Needs Improvement (<50%)';

$string['avggrade_axis'] = 'Average Grade (%)';
$string['percentage_axis'] = 'Score (%)';
$string['nogradesyet'] = 'No graded activities available yet.';
$string['noassignmentsyet'] = 'No graded assignments available yet.';
$string['nohistoryyet'] = 'No dated grade history available yet.';
$string['backtocourse'] = 'Back to course';
$string['backtodashboard'] = 'Back to Dashboard';
$string['loadingchart'] = 'Loading chart visualisation...';
$string['assessmentsheading'] = 'Recent Assessments & Quiz Results';
$string['assessment_col_activity'] = 'Assessment';
$string['assessment_col_course'] = 'Course';
$string['assessment_col_type'] = 'Type';
$string['assessment_col_score'] = 'Score';
$string['assessment_col_date'] = 'Graded';
$string['noassessments'] = 'No graded quiz or assignment results recorded yet.';

$string['privacy:metadata'] = 'The Cynaris Learning Stats block only displays aggregated Moodle data and does not store any personal user data.';
