<?php
/*
|--------------------------------------------------------------------------
| ColibriPlus - The Social Network Web Application.
|--------------------------------------------------------------------------
| Author: Mansur Terla. Full-Stack Web Developer, UI/UX Designer.
| Website: www.terla.me
| E-mail: mansurtl.contact@gmail.com
| Instagram: @mansur_terla
| Telegram: @mansurtl_contact
|--------------------------------------------------------------------------
| Copyright (c)  ColibriPlus. All rights reserved.
|--------------------------------------------------------------------------
*/

namespace App\Actions\Post;

use App\Models\Post;
use App\Actions\Media\DeleteMediaAction;
use App\Actions\Comment\DeleteCommentAction;

class DeletePostAction
{
	private $postData;

	public function __construct(Post $postData)
	{
		$this->postData = $postData;
	}

	public function execute()
	{
		$this->postData->media->each(function ($mediaItem) {
			(new DeleteMediaAction($mediaItem))->execute();
		});

		// Delete quote posts recursively so their own attachments and relations are cleaned up too.
		Post::where('quote_post_id', $this->postData->id)
			->chunkById(100, function ($quotedPosts) {
				foreach ($quotedPosts as $quotedPost) {
					(new self($quotedPost))->execute();
				}
			});

		$this->postData->linkSnapshot()->delete();
		$this->postData->reports()->delete();
		$this->postData->poll()->delete();
		$this->postData->reactions()->delete();
		$this->postData->pins()->delete();

		$this->postData->comments()->chunkById(500, function ($comments) {
			foreach ($comments as $comment) {
				(new DeleteCommentAction($comment))->execute();
			}
		});

		$this->postData->delete();
	}
}