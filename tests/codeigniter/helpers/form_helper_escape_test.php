<?php

/**
 * Form helpers escape attribute values and option text, not only 'value'
 */
class Form_helper_escape_test extends CI_TestCase {

	public function set_up()
	{
		$this->ci_set_config('charset', 'UTF-8');
		$this->helper('form');
	}

	// --------------------------------------------------------------------

	public function test_attribute_values_are_escaped()
	{
		$xss = '"><script>alert(1)</script>';

		foreach (array('form_input', 'form_password', 'form_upload', 'form_textarea', 'form_checkbox', 'form_radio', 'form_submit', 'form_reset', 'form_button') as $helper)
		{
			$html = $helper(array('name' => 'field', 'placeholder' => $xss, 'title' => $xss, 'data-x' => $xss));

			$this->assertStringNotContainsString('<script>', $html, $helper);
			$this->assertStringContainsString('placeholder="&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;"', $html, $helper);
		}

		// Attributes given as a separate array
		$html = form_input('field', '', array('placeholder' => $xss));
		$this->assertStringNotContainsString('<script>', $html);

		$html = form_label('Name', 'name', array('title' => $xss));
		$this->assertStringNotContainsString('<script>', $html);
	}

	// --------------------------------------------------------------------

	public function test_dropdown_text_and_labels_are_escaped()
	{
		$html = form_dropdown('owner', array(
			'1' => '</option><script>alert(1)</script>',
			'Group "A"><script>alert(2)</script>' => array('2' => '<script>alert(3)</script>')
		), array(), array('title' => '"><script>alert(4)</script>'));

		$this->assertStringNotContainsString('<script>', $html);
		$this->assertStringContainsString('<option value="1">&lt;/option&gt;&lt;script&gt;alert(1)&lt;/script&gt;</option>', $html);
		$this->assertStringContainsString('<optgroup label="Group &quot;A&quot;&gt;&lt;script&gt;alert(2)&lt;/script&gt;">', $html);
	}

	// --------------------------------------------------------------------

	public function test_label_target_and_hidden_names_are_escaped()
	{
		$xss = '"><script>alert(1)</script>';

		$this->assertStringNotContainsString('<script>', form_label('Name', $xss));
		$this->assertStringNotContainsString('<script>', form_hidden($xss, 'x'));
		$this->assertStringNotContainsString('<script>', form_hidden(array($xss => 'x')));
	}

	// --------------------------------------------------------------------

	public function test_invalid_characters_are_replaced_not_lost()
	{
		$html = form_dropdown('c', array('1' => "Caf\xE9"));
		$this->assertStringContainsString("<option value=\"1\">Caf\u{FFFD}</option>", $html);

		$html = form_input(array('name' => 'q', 'placeholder' => "Caf\xE9"));
		$this->assertStringContainsString("placeholder=\"Caf\u{FFFD}\"", $html);
	}

	// --------------------------------------------------------------------

	public function test_plain_and_already_escaped_values_are_unchanged()
	{
		// Already escaped text is not escaped twice
		$this->assertSame(
			"<option value=\"1\">&nbsp;&nbsp;Child &amp; more</option>\n",
			substr(form_dropdown('tree', array('1' => '&nbsp;&nbsp;Child &amp; more')), strlen("<select name=\"tree\">\n"), -strlen("</select>\n"))
		);

		$this->assertSame(
			'<input type="text" name="q" value="" placeholder="Search &amp; find" class="wide"  />'."\n",
			form_input(array('name' => 'q', 'placeholder' => 'Search &amp; find', 'class' => 'wide'))
		);

		// An attribute string is used as given
		$this->assertSame(
			'<input type="text" name="q" value=""  onclick="go(\'x\')" />'."\n",
			form_input('q', '', 'onclick="go(\'x\')"')
		);
	}
}
