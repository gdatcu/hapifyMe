import React, { useState } from 'react';
import { View, Text, Image, StyleSheet, TouchableOpacity } from 'react-native';
import { Ionicons, FontAwesome } from '@expo/vector-icons';
import { Post } from '../types';
import { colors } from '../theme/colors';
import { getFullImageUrl, api } from '../services/api';

interface PostCardProps {
  post: Post;
  onPress?: () => void;
  onCommentPress?: () => void;
}

export const PostCard: React.FC<PostCardProps> = ({ post, onPress, onCommentPress }) => {
  const initialLikes = post.likes_count ?? post.likes ?? 0;
  const initialLiked = post.user_context?.has_liked ?? post.is_liked ?? false;
  const initialSaved = post.user_context?.is_saved ?? post.is_saved ?? false;

  const [likesCount, setLikesCount] = useState<number>(initialLikes);
  const [isLiked, setIsLiked] = useState<boolean>(initialLiked);
  const [isSaved, setIsSaved] = useState<boolean>(initialSaved);
  const [poll, setPoll] = useState(post.poll);

  const postImage = post.image_url || post.image;
  const commentsCount = post.comments_count ?? post.comments ?? 0;
  const sharesCount = post.shares_count ?? post.shares ?? 0;
  const viewsCount = post.views_count ?? post.views ?? 0;

  const handleLikeToggle = async () => {
    const nextState = !isLiked;
    setIsLiked(nextState);
    setLikesCount(prev => nextState ? prev + 1 : Math.max(0, prev - 1));

    try {
      await api.post(`/posts/${post.id}/react`, { reaction: 'like' });
    } catch (e) {
      // Revert on error
      setIsLiked(!nextState);
      setLikesCount(prev => !nextState ? prev + 1 : Math.max(0, prev - 1));
    }
  };

  const handleSaveToggle = async () => {
    setIsSaved(!isSaved);
    try {
      await api.post(`/posts/${post.id}/save`);
    } catch (e) {
      setIsSaved(isSaved);
    }
  };

  const handleVotePoll = async (optionId: number) => {
    if (!poll || poll.user_has_voted) return;

    try {
      const res = await api.post(`/posts/${post.id}/poll/vote`, { option_id: optionId });
      if (res.data?.success && res.data?.data) {
        setPoll(res.data.data);
      }
    } catch (e) {
      console.warn('Failed to vote on poll:', e);
    }
  };

  return (
    <View style={styles.card}>
      {/* Header */}
      <View style={styles.header}>
        <Image
          source={{ uri: getFullImageUrl(post.added_by.avatar) }}
          style={styles.avatar}
        />
        <View style={styles.headerText}>
          <View style={styles.nameRow}>
            <Text style={styles.name} numberOfLines={1}>{post.added_by.name}</Text>
            {post.is_pinned && (
              <View style={styles.pinBadge}>
                <Ionicons name="pin" size={12} color="#38bdf8" />
                <Text style={styles.pinText}>PINNED</Text>
              </View>
            )}
          </View>
          <Text style={styles.handle}>
            @{post.added_by.username} · {post.time_ago}
            {post.is_edited && <Text style={styles.editedText}> (edited)</Text>}
          </Text>
        </View>
        <TouchableOpacity onPress={handleSaveToggle} hitSlop={{ top: 10, bottom: 10, left: 10, right: 10 }}>
          <Ionicons
            name={isSaved ? "bookmark" : "bookmark-outline"}
            size={20}
            color={isSaved ? colors.primary : colors.textMuted}
          />
        </TouchableOpacity>
      </View>

      {/* Body Text */}
      <TouchableOpacity activeOpacity={0.85} onPress={onPress}>
        <Text style={styles.body}>{post.body}</Text>
      </TouchableOpacity>

      {/* Attached Image */}
      {postImage ? (
        <TouchableOpacity activeOpacity={0.9} onPress={onPress}>
          <Image
            source={{ uri: getFullImageUrl(postImage) }}
            style={styles.postImage}
            resizeMode="cover"
          />
        </TouchableOpacity>
      ) : null}

      {/* Attached Poll */}
      {poll ? (
        <View style={styles.pollContainer}>
          <Text style={styles.pollQuestion}>{poll.question}</Text>
          {poll.options.map((opt) => (
            <TouchableOpacity
              key={opt.id}
              disabled={poll.user_has_voted}
              onPress={() => handleVotePoll(opt.id)}
              style={[
                styles.pollOption,
                opt.user_voted && styles.pollOptionVoted,
              ]}
            >
              <View
                style={[
                  styles.pollProgressBar,
                  { width: `${opt.percent}%` },
                  opt.user_voted && styles.pollProgressBarActive,
                ]}
              />
              <View style={styles.pollContent}>
                <Text style={[styles.pollOptionText, opt.user_voted && styles.pollTextBold]}>
                  {opt.option_text}
                </Text>
                {poll.user_has_voted && (
                  <Text style={styles.pollPercentText}>{opt.percent}%</Text>
                )}
              </View>
            </TouchableOpacity>
          ))}
          <Text style={styles.pollMeta}>{poll.total_votes} votes total</Text>
        </View>
      ) : null}

      {/* Actions Footer */}
      <View style={styles.footer}>
        <TouchableOpacity style={styles.actionBtn} onPress={handleLikeToggle}>
          <Ionicons
            name={isLiked ? "heart" : "heart-outline"}
            size={20}
            color={isLiked ? colors.danger : colors.textMuted}
          />
          <Text style={[styles.actionText, isLiked && { color: colors.danger }]}>
            {likesCount}
          </Text>
        </TouchableOpacity>

        <TouchableOpacity style={styles.actionBtn} onPress={onCommentPress || onPress}>
          <Ionicons name="chatbubble-outline" size={18} color={colors.textMuted} />
          <Text style={styles.actionText}>{commentsCount}</Text>
        </TouchableOpacity>

        <TouchableOpacity style={styles.actionBtn}>
          <Ionicons name="repeat-outline" size={20} color={colors.textMuted} />
          <Text style={styles.actionText}>{sharesCount}</Text>
        </TouchableOpacity>

        <View style={styles.actionBtn}>
          <Ionicons name="eye-outline" size={18} color={colors.textLight} />
          <Text style={[styles.actionText, { color: colors.textLight }]}>{viewsCount}</Text>
        </View>
      </View>
    </View>
  );
};

const styles = StyleSheet.create({
  card: {
    backgroundColor: colors.cardBackground,
    borderRadius: 16,
    padding: 16,
    marginHorizontal: 16,
    marginBottom: 14,
    borderWidth: 1,
    borderColor: colors.borderSubtle,
  },
  header: {
    flexDirection: 'row',
    alignItems: 'center',
    marginBottom: 12,
  },
  avatar: {
    width: 44,
    height: 44,
    borderRadius: 22,
    marginRight: 12,
    borderWidth: 1.5,
    borderColor: colors.primary,
  },
  headerText: {
    flex: 1,
  },
  nameRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
  },
  name: {
    color: colors.text,
    fontSize: 16,
    fontWeight: '700',
  },
  pinBadge: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(56, 189, 248, 0.15)',
    paddingHorizontal: 6,
    paddingVertical: 2,
    borderRadius: 6,
    gap: 3,
  },
  pinText: {
    color: '#38bdf8',
    fontSize: 10,
    fontWeight: '800',
  },
  handle: {
    color: colors.textMuted,
    fontSize: 13,
    marginTop: 2,
  },
  editedText: {
    fontStyle: 'italic',
    color: colors.textLight,
  },
  body: {
    color: colors.text,
    fontSize: 15,
    lineHeight: 22,
    marginBottom: 12,
  },
  postImage: {
    width: '100%',
    height: 220,
    borderRadius: 12,
    marginBottom: 12,
    backgroundColor: '#0b1120',
  },
  pollContainer: {
    backgroundColor: 'rgba(15, 23, 42, 0.6)',
    borderRadius: 12,
    padding: 12,
    marginBottom: 12,
  },
  pollQuestion: {
    color: colors.text,
    fontSize: 15,
    fontWeight: '600',
    marginBottom: 10,
  },
  pollOption: {
    height: 40,
    borderRadius: 8,
    backgroundColor: 'rgba(255, 255, 255, 0.05)',
    marginBottom: 8,
    overflow: 'hidden',
    justifyContent: 'center',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.1)',
  },
  pollOptionVoted: {
    borderColor: colors.primary,
  },
  pollProgressBar: {
    position: 'absolute',
    top: 0,
    left: 0,
    bottom: 0,
    backgroundColor: 'rgba(56, 189, 248, 0.15)',
  },
  pollProgressBarActive: {
    backgroundColor: 'rgba(56, 189, 248, 0.35)',
  },
  pollContent: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    paddingHorizontal: 12,
    alignItems: 'center',
  },
  pollOptionText: {
    color: colors.text,
    fontSize: 14,
  },
  pollTextBold: {
    fontWeight: '700',
    color: colors.primary,
  },
  pollPercentText: {
    color: colors.textMuted,
    fontSize: 13,
    fontWeight: '600',
  },
  pollMeta: {
    color: colors.textLight,
    fontSize: 12,
    textAlign: 'right',
    marginTop: 4,
  },
  footer: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    borderTopWidth: 1,
    borderTopColor: colors.borderSubtle,
    paddingTop: 12,
    marginTop: 4,
  },
  actionBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
  },
  actionText: {
    color: colors.textMuted,
    fontSize: 13,
    fontWeight: '600',
  },
});
