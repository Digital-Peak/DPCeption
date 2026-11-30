<?php
/**
 * @package    DPCeption
 * @copyright  Copyright (C) 2023 Digital Peak GmbH. <https://www.digital-peak.com>
 * @license    https://www.gnu.org/licenses/gpl-3.0.html GNU/GP
 */

namespace DigitalPeak\Module;

use Codeception\Lib\ModuleContainer;
use Codeception\Module;
use DigitalPeak\ThinHTTP\ClientFactoryAwareTrait;
use DigitalPeak\ThinHTTP\CurlClientFactory;

class DPMail extends Module
{
	use ClientFactoryAwareTrait;

	protected array $requiredFields = ['url'];

	public function __construct(protected ModuleContainer $moduleContainer, ?array $config = null)
	{
		parent::__construct($moduleContainer, $config);

		$this->setClientFactory(new CurlClientFactory());
	}

	public function clearEmails(): void
	{
		$this->getClientFactory()->create()->delete($this->_getConfig('url') . '/messages');
	}

	public function seeNumberOfMails(int $count): void
	{
		$mails = $this->getMails();

		$this->assertEquals($count, \count($mails), print_r($mails, true));
	}

	public function seeInEmailSubjects(string $text): void
	{
		$subjects = array_column($this->getMails(), 'subject');
		foreach ($subjects as $subject) {
			if (stripos((string)$subject, $text) !== false) {
				return;
			}
		}

		$this->assertContains($text, $subjects, print_r($subjects, true));
	}

	public function seeInEmails(string $text): void
	{
		$mailContents = $this->getMailContents('html');

		$this->assertStringContainsStringIgnoringCase($text, $mailContents, $mailContents);
	}

	public function dontSeeInEmails(string $text): void
	{
		$mailContents = $this->getMailContents('html');

		$this->assertStringNotContainsStringIgnoringCase($text, $mailContents, $mailContents);
	}

	public function seeInPlainEmails(string $text): void
	{
		$mailContents = $this->getMailContents('plain');

		$this->assertStringContainsStringIgnoringCase($text, $mailContents, $mailContents);
	}

	public function dontSeeInPlainEmails(string $text): void
	{
		$mailContents = $this->getMailContents('plain');

		$this->assertStringNotContainsStringIgnoringCase($text, $mailContents, $mailContents);
	}

	/**
	 * Checks that all mails do contain the given format, like plain or html.
	 */
	public function seeFormatInEmails(string $format): void
	{
		foreach ($this->getMails(true) as $email) {
			$this->assertContains($format, $email->formats, print_r($email->formats, true));
		}
	}

	/**
	 * Checks that no mail does contain the given format, like plain or html.
	 */
	public function dontSeeFormatInEmails(string $format): void
	{
		foreach ($this->getMails(true) as $email) {
			$this->assertNotContains($format, $email->formats, print_r($email->formats, true));
		}
	}

	public function seeSenderInMail(string $sender): void
	{
		$senders = array_column($this->getMails(), 'sender');

		$this->assertContains('<' . $sender . '>', $senders, print_r($senders, true));
	}

	public function dontSeeSenderInMail(string $sender): void
	{
		$senders = array_column($this->getMails(), 'sender');

		$this->assertNotContains('<' . $sender . '>', $senders, print_r($senders, true));
	}

	public function seeInRecipients(string $recipient): void
	{
		$recipients = array_merge([], ...array_column($this->getMails(), 'recipients'));

		$this->assertContains('<' . $recipient . '>', $recipients, print_r($recipients, true));
	}

	public function dontSeeInRecipients(string $recipient): void
	{
		$recipients = array_merge([], ...array_column($this->getMails(), 'recipients'));

		$this->assertNotContains('<' . $recipient . '>', $recipients, print_r($recipients, true));
	}

	public function hasAttachmentsInMails(string $fileName): void
	{
		$mailContents = $this->getMailContents('source');

		$this->assertStringContainsStringIgnoringCase('Content-Disposition: attachment; filename=' . $fileName, $mailContents, $mailContents);
	}

	public function hasNotAttachmentsInMails(string $fileName): void
	{
		$mailContents = $this->getMailContents('source');

		$this->assertStringNotContainsStringIgnoringCase('Content-Disposition: attachment; filename=' . $fileName, $mailContents);
	}

	/**
	 * Returns the mails, when details is set, then every mail contains all information like the available formats.
	 */
	private function getMails(bool $withDetails = false): array
	{
		$mails = $this->getClientFactory()->create()->get($this->_getConfig('url') . '/messages')->data;
		if (!$withDetails) {
			return $mails;
		}

		return array_map(fn (\stdClass $email) => $this->getClientFactory()->create()->get($this->_getConfig('url') . '/messages/' . $email->id . '.json'), $mails);
	}

	/**
	 * Returns the concatenated content of the given format of all mails which do support the format.
	 */
	private function getMailContents(string $format): string
	{
		$mailContents = '';
		foreach ($this->getMails(true) as $email) {
			if (!\in_array($format, $email->formats, true)) {
				continue;
			}

			$mailContents .= $this->getClientFactory()->create()->get($this->_getConfig('url') . '/messages/' . $email->id . '.' . $format)->dp->body;
		}

		return $mailContents;
	}
}
