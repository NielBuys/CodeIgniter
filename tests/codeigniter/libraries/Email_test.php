<?php

/**
 * Email library: SMTP commands built from recipient addresses
 */
class Email_test extends CI_TestCase {

	public function set_up()
	{
		$this->ci_set_config('charset', 'UTF-8');

		$ci = $this->ci_instance();
		$ci->lang = $this->getMockBuilder('CI_Lang')->onlyMethods(array('load', 'line'))->getMock();
		$ci->lang->expects($this->any())->method('line')->willReturn(FALSE);
	}

	// --------------------------------------------------------------------

	public function test_smtp_refuses_line_break_in_recipient()
	{
		// Each would end the RCPT TO line early and start another command
		$payloads = array(
			"other@example.org>\r\nRCPT TO:<third@example.org",
			"other@example.org\nDATA",
			"other@example.org\rDATA"
		);

		foreach (array('to', 'cc', 'bcc') as $method)
		{
			foreach (array(FALSE, TRUE) as $dsn)
			{
				foreach ($payloads as $payload)
				{
					$email = $this->_smtp_email($dsn);
					$method === 'to' OR $email->to('sam@example.com');
					$email->$method($payload);

					$label = $method.($dsn ? ' with DSN' : '').': '.json_encode($payload);
					$this->assertFalse($email->send(FALSE), $label);
					$this->assertNotContains('DATA', $email->sent, $label);

					foreach ($email->sent as $line)
					{
						$this->assertFalse(strpbrk($line, "\r\n"), $label.' sent '.json_encode($line));
					}
				}
			}
		}
	}

	// --------------------------------------------------------------------

	public function test_smtp_sends_plain_recipients()
	{
		$email = $this->_smtp_email(FALSE);
		$email->to('sam@example.com');
		$email->cc('Kim Sample <kim@example.com>');
		$email->bcc('lee@example.com, pat@example.com');

		$this->assertTrue($email->send(FALSE));
		$this->assertSame(
			array(
				'MAIL FROM:<noreply@example.com>',
				'RCPT TO:<sam@example.com>',
				'RCPT TO:<kim@example.com>',
				'RCPT TO:<lee@example.com>',
				'RCPT TO:<pat@example.com>',
				'DATA'
			),
			array_slice($email->sent, 0, 6)
		);
	}

	// --------------------------------------------------------------------

	protected function _smtp_email($dsn)
	{
		$email = new Email_smtp_capture(array(
			'protocol' => 'smtp',
			'smtp_host' => 'localhost',
			// RSET instead of QUIT, so no connection is closed
			'smtp_keepalive' => TRUE,
			'dsn' => $dsn
		));

		$email->from('noreply@example.com');
		$email->subject('Test');
		$email->message('Test');

		return $email;
	}
}

// --------------------------------------------------------------------

/**
 * Records the SMTP conversation instead of opening a connection
 */
class Email_smtp_capture extends CI_Email {

	public $sent = array();

	protected function _smtp_connect()
	{
		return TRUE;
	}

	protected function _smtp_authenticate()
	{
		return TRUE;
	}

	protected function _send_data($data)
	{
		$this->sent[] = $data;
		return TRUE;
	}

	protected function _get_smtp_data()
	{
		$last = end($this->sent);
		if ($last === 'DATA')
		{
			return '354 Go ahead';
		}

		return ($last === 'QUIT') ? '221 Bye' : '250 OK';
	}
}
