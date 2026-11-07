import React, { useState } from 'react';
import {
  View,
  Text,
  Image,
  StyleSheet,
  TouchableOpacity,
  Modal,
  TextInput,
  Alert,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { Post } from '../types';
import { colors } from '../theme/colors';
import { getFullImageUrl, api } from '../services/api';
import { ImageLightboxModal } from './ImageLightboxModal';

interface PostCardProps {
  post: Post;
  onPress?: () => void;
  onCommentPress?: () => void;
  onTagPress?: (tag: string) => void;
  onUserPress?: (username: string) => void;
}

const REACTIONS = [
  { key: 'like', emoji: '👍', label: 'Like', color: '#38bdf8' },
  { key: 'love', emoji: '❤️', label: 'Love', color: '#f43f5e' },
  { key: 'haha', emoji: '😂', label: 'Haha', color: '#f59e0b' },
  { key: 'wow', emoji: '😮', label: 'Wow', color: '#a855f7' },
  { key: 'sad', emoji: '😢', label: 'Sad', color: '#0ea5e9' },
  { key: 'angry', emoji: '😡', label: 'Angry', color: '#ef4444' },
];

export const PostCard: React.FC<PostCardProps> = ({
  post,
  onPress,
  onCommentPress,
  onTagPress,
  onUserPress,
}) => {
  const initialLikes = post.likes_count ?? post.likes ?? 0;
  const initialLiked = post.user_context?.has_liked ?? post.is_liked ?? false;
  const initialReaction = post.user_context?.user_reaction ?? post.user_reaction ?? (initialLiked ? 'like' : null);
  const initialSaved = post.user_context?.is_saved ?? post.is_saved ?? false;

  const [likesCount, setLikesCount] = useState<number>(initialLikes);
  const [isLiked, setIsLiked] = useState<boolean>(initialLiked);
  const [userReaction, setUserReaction] = useState<string | null>(initialReaction);
  const [isSaved, setIsSaved] = useState<boolean>(initialSaved);
  const [poll, setPoll] = useState(post.poll);

  const [showReactionPicker, setShowReactionPicker] = useState(false);
  const [lightboxVisible, setLightboxVisible] = useState(false);

  // Repost modal state
  const [showShareModal, setShowShareModal] = useState(false);
  const [shareCommentary, setShareCommentary] = useState('');
  const [isSharing, setIsSharing] = useState(false);
  const [sharesCount, setSharesCount] = useState<number>(post.shares_count ?? post.shares ?? 0);

  const postImage = post.image_url || post.image;
  const commentsCount = post.comments_count ?? post.comments ?? 0;
  const viewsCount = post.views_count ?? post.views ?? 0;

  const handleSelectReaction = async (reactionKey: string) => {
    setShowReactionPicker(false);
    const prevReaction = userReaction;
    const prevLiked = isLiked;
    const prevCount = likesCount;

    if (userReaction === reactionKey) {
      // Toggle reaction off
      setUserReaction(null);
      setIsLiked(false);
      setLikesCount(Math.max(0, likesCount - 1));
    } else {
      // Set or switch reaction
      setUserReaction(reactionKey);
      setIsLiked(true);
      if (!isLiked) {
        setLikesCount(likesCount + 1);
      }
    }

    try {
      await api.post(`/posts/${post.id}/react`, { reaction: reactionKey });
    } catch (e) {
      setUserReaction(prevReaction);
      setIsLiked(prevLiked);
      setLikesCount(prevCount);
    }
  };

  const handleLikeQuickTap = () => {
    if (isLiked) {
      handleSelectReaction(userReaction || 'like');
    } else {
      handleSelectReaction('like');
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

  const handleRepost = async () => {
    setIsSharing(true);
    try {
      const res = await api.post(`/posts/${post.id}/repost`, {
        body: shareCommentary.trim(),
      });
      if (res.data?.success) {
        setSharesCount(prev => prev + 1);
        setShowShareModal(false);
        setShareCommentary('');
        Alert.alert('Shared!', 'Post successfully shared to your timeline.');
      } else {
        Alert.alert('Error', res.data?.message || 'Could not share post');
      }
    } catch (e: any) {
      Alert.alert('Error', e.response?.data?.message || 'Failed to share post');
    } finally {
      setIsSharing(false);
    }
  };

  // Render body with clickable #hashtags and @mentions
  const renderFormattedBody = (text: string) => {
    if (!text) return null;
    const tokens = text.split(/(\s+)/);

    return (
      <Text style={styles.body}>
        {tokens.map((token, i) => {
          if (token.startsWith('#') && token.length > 1) {
            const cleanTag = token.replace(/[^a-zA-Z0-9_]/g, '');
            return (
              <Text
                key={i}
                style={styles.hashtag}
                onPress={() => onTagPress ? onTagPress(cleanTag) : null}
              >
                {token}
              </Text>
            );
          }
          if (token.startsWith('@') && token.length > 1) {
            const cleanUser = token.replace(/[^a-zA-Z0-9_-]/g, '');
            return (
              <Text
                key={i}
                style={styles.mention}
                onPress={() => onUserPress ? onUserPress(cleanUser) : null}
              >
                {token}
              </Text>
            );
          }
          return <Text key={i}>{token}</Text>;
        })}
      </Text>
    );
  };

  const activeReactionMeta = REACTIONS.find(r => r.key === userReaction);

  return (
    <View style={styles.card}>
      {/* Header */}
      <View style={styles.header}>
        <TouchableOpacity
          onPress={() => onUserPress && onUserPress(post.added_by.username)}
          activeOpacity={0.8}
        >
          <Image
            source={{ uri: getFullImageUrl(post.added_by.avatar) }}
            style={styles.avatar}
          />
        </TouchableOpacity>

        <View style={styles.headerText}>
          <View style={styles.nameRow}>
            <TouchableOpacity onPress={() => onUserPress && onUserPress(post.added_by.username)}>
              <Text style={styles.name} numberOfLines={1}>{post.added_by.name}</Text>
            </TouchableOpacity>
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
        {renderFormattedBody(post.body)}
      </TouchableOpacity>

      {/* Attached Image with Lightbox Tap */}
      {postImage ? (
        <TouchableOpacity
          activeOpacity={0.9}
          onPress={() => setLightboxVisible(true)}
          style={styles.imageWrapper}
        >
          <Image
            source={{ uri: getFullImageUrl(postImage) }}
            style={styles.postImage}
            resizeMode="cover"
          />
          <View style={styles.expandHint}>
            <Ionicons name="expand-outline" size={14} color="#ffffff" />
          </View>
        </TouchableOpacity>
      ) : null}

      {/* Embedded Shared Post if this is a repost */}
      {post.shared_post && (
        <View style={styles.sharedBox}>
          <View style={styles.sharedHeader}>
            <Image
              source={{ uri: getFullImageUrl(post.shared_post.added_by?.avatar) }}
              style={styles.sharedAvatar}
            />
            <View>
              <Text style={styles.sharedName}>{post.shared_post.added_by?.name}</Text>
              <Text style={styles.sharedHandle}>@{post.shared_post.added_by?.username}</Text>
            </View>
          </View>
          <Text style={styles.sharedBody}>{post.shared_post.body}</Text>
          {(post.shared_post.image_url || post.shared_post.image) && (
            <Image
              source={{ uri: getFullImageUrl(post.shared_post.image_url || post.shared_post.image) }}
              style={styles.sharedImage}
            />
          )}
        </View>
      )}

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

      {/* Floating Reactions Bar Picker */}
      {showReactionPicker && (
        <View style={styles.reactionPickerContainer}>
          {REACTIONS.map((r) => (
            <TouchableOpacity
              key={r.key}
              style={styles.reactionPickerBtn}
              onPress={() => handleSelectReaction(r.key)}
            >
              <Text style={styles.reactionPickerEmoji}>{r.emoji}</Text>
            </TouchableOpacity>
          ))}
        </View>
      )}

      {/* Actions Footer */}
      <View style={styles.footer}>
        <TouchableOpacity
          style={styles.actionBtn}
          onPress={handleLikeQuickTap}
          onLongPress={() => setShowReactionPicker(!showReactionPicker)}
        >
          {isLiked && activeReactionMeta ? (
            <View style={styles.activeReactionRow}>
              <Text style={{ fontSize: 16, marginRight: 4 }}>{activeReactionMeta.emoji}</Text>
              <Text style={[styles.actionText, { color: activeReactionMeta.color, fontWeight: '700' }]}>
                {likesCount}
              </Text>
            </View>
          ) : (
            <View style={styles.activeReactionRow}>
              <Ionicons name="heart-outline" size={20} color={colors.textMuted} />
              <Text style={styles.actionText}>{likesCount}</Text>
            </View>
          )}
        </TouchableOpacity>

        <TouchableOpacity style={styles.actionBtn} onPress={onCommentPress || onPress}>
          <Ionicons name="chatbubble-outline" size={18} color={colors.textMuted} />
          <Text style={styles.actionText}>{commentsCount}</Text>
        </TouchableOpacity>

        <TouchableOpacity style={styles.actionBtn} onPress={() => setShowShareModal(true)}>
          <Ionicons name="repeat-outline" size={20} color={colors.textMuted} />
          <Text style={styles.actionText}>{sharesCount}</Text>
        </TouchableOpacity>

        <View style={styles.actionBtn}>
          <Ionicons name="eye-outline" size={18} color={colors.textLight} />
          <Text style={[styles.actionText, { color: colors.textLight }]}>{viewsCount}</Text>
        </View>
      </View>

      {/* Fullscreen Lightbox Modal */}
      <ImageLightboxModal
        visible={lightboxVisible}
        imageUrl={postImage || null}
        onClose={() => setLightboxVisible(false)}
      />

      {/* Share / Repost Modal */}
      <Modal
        visible={showShareModal}
        transparent
        animationType="slide"
        onRequestClose={() => setShowShareModal(false)}
      >
        <View style={styles.modalOverlay}>
          <View style={styles.modalBox}>
            <View style={styles.modalHeader}>
              <Text style={styles.modalTitle}>Share Post</Text>
              <TouchableOpacity onPress={() => setShowShareModal(false)}>
                <Ionicons name="close" size={22} color={colors.textLight} />
              </TouchableOpacity>
            </View>
            <TextInput
              style={styles.modalInput}
              placeholder="Add your thoughts or quote this post..."
              placeholderTextColor={colors.textLight}
              value={shareCommentary}
              onChangeText={setShareCommentary}
              multiline
              autoFocus
            />
            <View style={styles.modalActions}>
              <TouchableOpacity
                style={styles.modalCancelBtn}
                onPress={() => setShowShareModal(false)}
              >
                <Text style={styles.modalCancelText}>Cancel</Text>
              </TouchableOpacity>
              <TouchableOpacity
                style={[styles.modalShareBtn, isSharing && { opacity: 0.7 }]}
                disabled={isSharing}
                onPress={handleRepost}
              >
                <Text style={styles.modalShareText}>{isSharing ? 'Sharing...' : 'Share Now'}</Text>
              </TouchableOpacity>
            </View>
          </View>
        </View>
      </Modal>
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
    borderColor: colors.cardBorder,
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
    backgroundColor: colors.borderSubtle,
  },
  headerText: {
    flex: 1,
    marginLeft: 12,
  },
  nameRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
  },
  name: {
    color: colors.text,
    fontSize: 15,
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
  hashtag: {
    color: colors.primary,
    fontWeight: '700',
  },
  mention: {
    color: '#38bdf8',
    fontWeight: '700',
  },
  imageWrapper: {
    position: 'relative',
    borderRadius: 12,
    overflow: 'hidden',
    marginBottom: 12,
  },
  postImage: {
    width: '100%',
    height: 240,
    borderRadius: 12,
    backgroundColor: '#0f172a',
  },
  expandHint: {
    position: 'absolute',
    top: 8,
    right: 8,
    backgroundColor: 'rgba(0, 0, 0, 0.6)',
    padding: 6,
    borderRadius: 16,
  },
  sharedBox: {
    borderWidth: 1,
    borderColor: colors.borderSubtle,
    borderRadius: 12,
    padding: 12,
    marginBottom: 12,
    backgroundColor: 'rgba(15, 23, 42, 0.5)',
  },
  sharedHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    marginBottom: 8,
  },
  sharedAvatar: {
    width: 28,
    height: 28,
    borderRadius: 14,
    marginRight: 8,
  },
  sharedName: {
    color: colors.text,
    fontSize: 13,
    fontWeight: '700',
  },
  sharedHandle: {
    color: colors.textMuted,
    fontSize: 11,
  },
  sharedBody: {
    color: colors.text,
    fontSize: 14,
    lineHeight: 19,
  },
  sharedImage: {
    width: '100%',
    height: 160,
    borderRadius: 8,
    marginTop: 8,
  },
  pollContainer: {
    backgroundColor: colors.inputBackground,
    borderRadius: 12,
    padding: 12,
    marginBottom: 12,
    borderWidth: 1,
    borderColor: colors.borderSubtle,
  },
  pollQuestion: {
    color: colors.text,
    fontSize: 15,
    fontWeight: '700',
    marginBottom: 10,
  },
  pollOption: {
    position: 'relative',
    borderRadius: 8,
    borderWidth: 1,
    borderColor: colors.borderSubtle,
    marginBottom: 8,
    overflow: 'hidden',
    height: 40,
    justifyContent: 'center',
  },
  pollOptionVoted: {
    borderColor: colors.primary,
  },
  pollProgressBar: {
    position: 'absolute',
    left: 0,
    top: 0,
    bottom: 0,
    backgroundColor: 'rgba(14, 165, 233, 0.25)',
  },
  pollProgressBarActive: {
    backgroundColor: 'rgba(14, 165, 233, 0.45)',
  },
  pollContent: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingHorizontal: 12,
    zIndex: 1,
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
    color: colors.text,
    fontSize: 13,
    fontWeight: '700',
  },
  pollMeta: {
    color: colors.textLight,
    fontSize: 12,
    textAlign: 'right',
    marginTop: 2,
  },
  reactionPickerContainer: {
    flexDirection: 'row',
    backgroundColor: '#1e293b',
    borderRadius: 24,
    paddingHorizontal: 8,
    paddingVertical: 6,
    marginBottom: 10,
    alignSelf: 'flex-start',
    borderWidth: 1,
    borderColor: colors.primary,
    elevation: 8,
    shadowColor: colors.primary,
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.3,
    shadowRadius: 8,
    gap: 6,
  },
  reactionPickerBtn: {
    paddingHorizontal: 6,
    paddingVertical: 2,
  },
  reactionPickerEmoji: {
    fontSize: 22,
  },
  footer: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    borderTopWidth: 1,
    borderTopColor: colors.borderSubtle,
    paddingTop: 12,
    marginTop: 4,
  },
  actionBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    paddingVertical: 4,
    paddingHorizontal: 8,
  },
  activeReactionRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
  },
  actionText: {
    color: colors.textMuted,
    fontSize: 13,
    fontWeight: '600',
  },
  modalOverlay: {
    flex: 1,
    backgroundColor: 'rgba(0, 0, 0, 0.7)',
    justifyContent: 'center',
    paddingHorizontal: 20,
  },
  modalBox: {
    backgroundColor: colors.cardBackground,
    borderRadius: 16,
    padding: 18,
    borderWidth: 1,
    borderColor: colors.cardBorder,
  },
  modalHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 12,
  },
  modalTitle: {
    color: colors.text,
    fontSize: 17,
    fontWeight: '700',
  },
  modalInput: {
    backgroundColor: colors.inputBackground,
    borderRadius: 10,
    borderWidth: 1,
    borderColor: colors.inputBorder,
    color: colors.text,
    padding: 12,
    minHeight: 80,
    textAlignVertical: 'top',
    fontSize: 15,
  },
  modalActions: {
    flexDirection: 'row',
    justifyContent: 'flex-end',
    marginTop: 14,
    gap: 10,
  },
  modalCancelBtn: {
    paddingHorizontal: 16,
    paddingVertical: 10,
  },
  modalCancelText: {
    color: colors.textMuted,
    fontSize: 14,
    fontWeight: '600',
  },
  modalShareBtn: {
    backgroundColor: colors.primary,
    paddingHorizontal: 18,
    paddingVertical: 10,
    borderRadius: 8,
  },
  modalShareText: {
    color: '#0f172a',
    fontSize: 14,
    fontWeight: '700',
  },
});
