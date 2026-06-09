<?php
namespace tool_bulkemail\task;

require_once('../../../../../config.php');
require_once($CFG->libdir.'/adminlib.php');
require_once($CFG->dirroot.'/admin/tool/bulkemail/user_email_form.php');

defined('MOODLE_INTERNAL') || die();

/**
 * Background task to send bulk emails via cron.
 */
class send_bulk_email_task extends \core\task\adhoc_task {

    public function execute() {
        global $DB;

        $data = $this->get_custom_data();
        $userids = $data->userids;
        $subject = $data->subject;
        $message = $data->message; 
        $sender = $data->sender;

        list($in, $params) = $DB->get_in_or_equal($userids);
        $users = $DB->get_recordset_select('user', "id $in", $params);
        if (empty($users)) {
            return;
        }

        foreach ($users as $user) {
            $recipient = null;
            $messagingpref = get_user_preferences('message_processor_email_with_subject_email', null, $user);
            $messagingpref = clean_param($messagingpref, PARAM_EMAIL);
            if (!empty($messagingpref) && !empty($CFG->messagingallowemailoverride)) {
                $recipient = clone($user);
                $recipient->email = $messagingpref;
            } else {
                $recipient = $user;
            }
            //TODO: retry if there's a connection error
            email_to_user($recipient, $sender, $subject, $message, $message);
        }
        $users->close();
    }
}