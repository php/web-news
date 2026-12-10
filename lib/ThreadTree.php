<?php

namespace PhpWeb;

class ThreadTree
{
    public $articles;
    public $root;
    public $tree = [];
    public $articleNumbers = [];
    public $extraRootChildren = [];

    public function __construct(array $articles)
    {
        $this->articles = $articles;

        /*
         * Index all messages first so a parent is only marked missing
         * if it is absent from the overview.
         */
        foreach ($this->articles as $articleNumber => $details) {
            $this->articleNumbers[$details['messageId']] = $articleNumber;
        }

        $roots = [];

        foreach ($this->articleNumbers as $messageId => $articleNumber) {
            /* Use the last non-empty message ID, ignoring malformed tokens such as <>. */
            preg_match_all('/<[^<>\s]+>/', $this->articles[$articleNumber]['references'] ?? '', $matches);
            $parent = end($matches[0]);

            if ($parent === false || $parent === $messageId) {
                $roots[$messageId] = true;
                continue;
            }

            $this->tree[$parent][] = $messageId;

            if (!isset($this->articleNumbers[$parent])) {
                $roots[$parent] = true;
            }
        }

        $this->root = array_key_first($roots) ?? array_key_first($this->articleNumbers);
        unset($roots[$this->root]);
        $this->extraRootChildren = array_keys($roots);
    }

    public function count()
    {
        return count($this->articleNumbers);
    }

    protected function printArticleAndChildren($messageId, $group, $charset, $depth = 0)
    {
        if (array_key_exists($messageId, $this->articleNumbers)) {
            $articleNumber = $this->articleNumbers[$messageId];

            # for debugging that we've actually handled all articles
            #unset($this->articleNumbers[$messageId]);

            $details = $this->articles[$articleNumber];
            $cleanArticlePath = "/" . urlencode($group) . "/" . urlencode((string) $articleNumber);

            echo "   <tr>\n";
            echo "    <td align=\"center\"><a href=\"$cleanArticlePath\">" . clean($articleNumber) . "</a></td>\n";
            echo "    <td>";
            echo str_repeat("&nbsp; &nbsp;", $depth ?? 0);
            echo "<a href=\"$cleanArticlePath\">";
            echo format_subject($details['subject'], $charset);
            echo "</a></td>\n";
            echo "    <td class=\"vcard\">" . format_author($details['author'], $charset) . "</td>\n";
            echo "    <td class=\"align-center\"><span class='monospace mod-small'>" .
                format_date($details['date']) . "</span></td>\n";
            echo "   </tr>\n";
        }

        // bail out if things are too deep
        if ($depth > 40) {
            error_log("Tree was too deep, didn't print children of {$messageId})");
            return;
        }

        if (array_key_exists($messageId, $this->tree)) {
            foreach ($this->tree[$messageId] as $child) {
                $this->printArticleAndChildren($child, $group, $charset, $depth + 1);
            }
        }
    }

    public function printRows($group, $charset = 'utf8')
    {
        $this->printArticleAndChildren($this->root, $group, $charset);
        foreach ($this->extraRootChildren as $root) {
            $this->printArticleAndChildren($root, $group, $charset, 1);
        }
    }

    public function printFullThread(
        $group,
        $includingArticleNumber,
        $charset = null
    ) {
        echo "<div class=\"list-tree\"><ul>";
        $this->printThread(
            group: $group,
            messageId: $this->root,
            activeArticleNumber: $includingArticleNumber,
            charset: $charset,
        );

        foreach ($this->extraRootChildren as $childMessageId) {
            $this->printThread(
                group: $group,
                activeArticleNumber: $includingArticleNumber,
                messageId: $childMessageId,
                charset: $charset,
            );
        }

        echo "</ul></div>";
    }

    public function printThread(
        $group,
        $messageId = null,
        $activeArticleNumber = null,
        $depth = 0,
        $subject = "",
        $charset = 'utf8'
    ) {
        if ($depth > 40) {
            echo "<li>Too deep!</li>";
            return;
        }


        # for debugging that we've actually handled all articles
        #unset($this->articleNumbers[$messageId]);

        echo '<li>';

        if (array_key_exists($messageId, $this->articleNumbers)) {
            $articleNumber = $this->articleNumbers[$messageId];
            $details = $this->articles[$articleNumber];

            if ($articleNumber != $activeArticleNumber) {
                echo "<a href=\"/" . urlencode($group) . "/" . urlencode((string) $articleNumber) . "\">";
            } else {
                echo "<b>";
            }
            echo
                '<span class="author">',
                format_author($details['author'], $charset, nameOnly: true),
                '</span>',
                '<span class="date">',
                '<time datetime="', format_date($details['date'], 'c'), '">',
                format_date($details['date']),
                '</time>',
                '</span>';

            $newSubject = format_subject($details['subject'], $charset, trimRe: true);
            if ($messageId != $this->root && $newSubject != $subject) {
                echo '<span class="subject">';
                echo format_subject($details['subject'], $charset);
                echo '</span>';
            }

            if ($articleNumber != $activeArticleNumber) {
                echo "</a>";
            } else {
                echo "</b>";
            }
        } else {
            echo "<i>Unknown Message</i>";
            $newSubject = $messageId;
        }

        if (array_key_exists($messageId, $this->tree)) {
            echo '<ul>';
            foreach ($this->tree[$messageId] as $childMessageId) {
                $this->printThread(
                    group: $group,
                    activeArticleNumber: $activeArticleNumber,
                    messageId: $childMessageId,
                    subject: $newSubject,
                    charset: $charset,
                    depth: $depth + 1,
                );
            }
            echo '</ul>';
        }

        echo "</li>";
    }
}
